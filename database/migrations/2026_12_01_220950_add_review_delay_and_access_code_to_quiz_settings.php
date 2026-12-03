<?php

use App\Support\Database\Adaptive;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Ajustes del examen pedidos en QA (01/12, ADR-096):
 * - `review_delay_minutes`: minutos tras el fin efectivo para ver la corrección y solicitar revisión, por examen. NULL
 *   conserva el valor global `quiz_review_delay_minutes` (ADR-040) para los cuestionarios ya creados.
 * - `access_code_encrypted`: clave que el estudiante escribe para empezar el intento. Va cifrada con la APP_KEY, como
 *   la clave de matrícula (ADR-080), para que el docente pueda volver a verla y dictarla en clase.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('quiz_settings', function (Blueprint $table) {
            $table->unsignedSmallInteger('review_delay_minutes')->nullable();
            $table->text('access_code_encrypted')->nullable();
        });

        Adaptive::check('quiz_settings', 'quiz_settings_review_delay', 'review_delay_minutes IS NULL OR review_delay_minutes BETWEEN 0 AND 1440');
    }

    public function down(): void
    {
        if (Adaptive::isPgsql()) {
            DB::statement('ALTER TABLE quiz_settings DROP CONSTRAINT IF EXISTS quiz_settings_review_delay');
        }

        Schema::table('quiz_settings', function (Blueprint $table) {
            $table->dropColumn(['review_delay_minutes', 'access_code_encrypted']);
        });
    }
};
