<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\Alcance;
use App\Support\DbContext;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\DB;

/**
 * Integraciones (RNF09): Google Workspace, correo institucional y WebAuthn. La configuración se guarda
 * cifrada; los secretos nunca se vuelven a mostrar (solo «guardado»).
 */
class IntegracionService
{
    /** clave => [título, [campo => [etiqueta, secreto]]] */
    public const DEFINICION = [
        'google_workspace' => ['Google Workspace', ['client_id' => ['ID de cliente OAuth', false], 'client_secret' => ['Secreto del cliente', true], 'allowed_domain' => ['Dominio permitido', false]]],
        'correo' => ['Correo institucional (SMTP)', ['host' => ['Servidor', false], 'port' => ['Puerto', false], 'username' => ['Usuario', false], 'password' => ['Contraseña', true], 'from' => ['Remitente', false]]],
        'webauthn' => ['Passkey (WebAuthn)', ['rp_id' => ['Dominio de la aplicación (RP ID)', false], 'rp_name' => ['Nombre visible', false]]],
    ];

    public function __construct(private Alcance $alcance) {}

    /**
     * @return array<string, array{titulo: string, campos: array<string, array{etiqueta: string, secreto: bool, valor: string, guardado: bool}>, configurada: bool}>
     */
    public function listar(User $admin): array
    {
        $this->alcance->exigir($admin, 'integraciones.gestionar');
        $guardadas = DB::table('integrations')->pluck('settings', 'key');

        return collect(self::DEFINICION)->map(function ($def, $clave) use ($guardadas) {
            $valores = $this->leer($guardadas[$clave] ?? null);
            $campos = collect($def[1])->map(fn ($c, $campo) => ['etiqueta' => $c[0], 'secreto' => $c[1], 'valor' => $c[1] ? '' : (string) ($valores[$campo] ?? ''), 'guardado' => filled($valores[$campo] ?? null)])->all();

            return ['titulo' => $def[0], 'campos' => $campos, 'configurada' => collect($campos)->every(fn ($c) => $c['guardado'])];
        })->all();
    }

    /**
     * @param  array<string, string|null>  $datos  los secretos vacíos conservan el valor anterior
     */
    public function guardar(User $admin, string $clave, array $datos): void
    {
        $this->alcance->exigir($admin, 'integraciones.gestionar');
        abort_unless(isset(self::DEFINICION[$clave]), 404);
        $actual = $this->leer(DB::table('integrations')->where('key', $clave)->value('settings'));
        foreach (self::DEFINICION[$clave][1] as $campo => [, $secreto]) {
            if ($secreto && blank($datos[$campo] ?? null)) {
                continue;
            }
            $actual[$campo] = trim((string) ($datos[$campo] ?? ''));
        }
        DbContext::run(fn () => DB::table('integrations')->updateOrInsert(['key' => $clave], ['settings' => Crypt::encryptString(json_encode($actual)), 'updated_at' => now(), 'created_at' => now()]), 'integration.saved');
    }

    /**
     * @return array<string, mixed>
     */
    private function leer(?string $cifrado): array
    {
        if (! $cifrado) {
            return [];
        }
        try {
            return json_decode(Crypt::decryptString($cifrado), true) ?: [];
        } catch (\Throwable) {
            return [];
        }
    }
}
