<?php

namespace App\Modules\Identidad\Services;

use App\Models\User;
use App\Support\DbContext;
use App\Support\DbError;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Laravel\Socialite\Contracts\User as PerfilGoogle;

/**
 * Inicio de sesión con Google @ues.edu.sv (RF01, ADR-007, docs/08 Flujos/Flujo Inicio de sesión con Google.md).
 *
 * El parámetro `hd` del redirect solo filtra el selector de Google: aquí se valida en el servidor el claim `hd`,
 * `email_verified` y el sufijo del correo. Sin autorregistro; el `sub` se vincula en el primer ingreso y desde
 * entonces identifica al usuario. Cada intento queda en `login_history` (RNF02).
 */
class GoogleAuthService
{
    public function configurado(): bool
    {
        return filled(config('services.google.client_id')) && filled(config('services.google.client_secret'));
    }

    public function dominio(): string
    {
        return (string) config('services.google.allowed_domain', 'ues.edu.sv');
    }

    /**
     * @throws ValidationException con la clave `google` y el mensaje para la pantalla de inicio de sesión.
     */
    public function autenticar(PerfilGoogle $perfil): User
    {
        $raw = $perfil->getRaw();
        $correo = mb_strtolower(trim((string) $perfil->getEmail()));
        $sub = (string) $perfil->getId();

        $dominioValido = ($raw['hd'] ?? null) === $this->dominio()
            && ($raw['email_verified'] ?? false) === true
            && str_ends_with($correo, '@'.$this->dominio());
        if (! $dominioValido || $sub === '') {
            $this->rechazar($correo, null, 'domain', __('Use su correo institucional @:dominio.', ['dominio' => $this->dominio()]));
        }

        $usuario = User::query()->where('google_sub', $sub)->first()
            ?? User::query()->where('institutional_email', $correo)->first();

        if ($usuario === null) {
            $this->rechazar($correo, null, 'not_registered', __('Su cuenta no está habilitada; contacte al administrador.'));
        }
        if ($usuario->google_sub !== null && $usuario->google_sub !== $sub) {
            $this->rechazar($correo, $usuario->id, 'sub_mismatch', __('Su cuenta no está habilitada; contacte al administrador.'));
        }
        if (! $usuario->is_active) {
            $this->rechazar($correo, $usuario->id, 'inactive', __('Su cuenta está desactivada; contacte al administrador.'));
        }

        // Primero se guarda (el usuario es el actor de la auditoría, sin sesión todavía) y solo entonces se inicia la sesión.
        Auth::setUser($usuario);
        try {
            DbContext::run(fn () => $usuario->forceFill(['google_sub' => $sub, 'last_login_at' => now()])->save(), 'login');
        } catch (QueryException $excepcion) {
            throw DbError::toDomain($excepcion);
        }
        Auth::login($usuario);
        session()->regenerate();
        $this->registrar($correo, $usuario->id, 'success');

        return $usuario;
    }

    /**
     * @return never
     */
    private function rechazar(string $correo, ?int $usuarioId, string $motivo, string $mensaje): void
    {
        $this->registrar($correo, $usuarioId, 'failure', $motivo);

        throw ValidationException::withMessages(['google' => $mensaje])->redirectTo(route('login'));
    }

    /**
     * `login_history` es de solo inserción (inmutable en PostgreSQL) y no lleva auditoría: no necesita DbContext.
     */
    private function registrar(string $correo, ?int $usuarioId, string $resultado, ?string $motivo = null): void
    {
        DB::table('login_history')->insert([
            'user_id' => $usuarioId,
            'attempted_email' => $correo === '' ? '(sin correo)' : $correo,
            'ip_address' => request()->ip(),
            'user_agent' => request()->userAgent(),
            'result' => $resultado,
            'failure_reason' => $motivo,
            'occurred_at' => now(),
        ]);
    }
}
