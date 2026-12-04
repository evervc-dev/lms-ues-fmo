<?php

use App\Support\Database\Adaptive;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Entrega tardía definida en la rúbrica (QA 01/12, ADR-097): un criterio de puntualidad se asigna solo al calificar,
 * con todos sus puntos si la entrega llegó a tiempo y con `late_points` si llegó tarde. NULL = criterio normal.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('rubric_criteria', function (Blueprint $table) {
            $table->decimal('late_points', 6, 2)->nullable();
        });

        Adaptive::check('rubric_criteria', 'rubric_criteria_late_points', 'late_points IS NULL OR (late_points >= 0 AND late_points <= max_points)');
    }

    public function down(): void
    {
        if (Adaptive::isPgsql()) {
            DB::statement('ALTER TABLE rubric_criteria DROP CONSTRAINT IF EXISTS rubric_criteria_late_points');
        }

        Schema::table('rubric_criteria', function (Blueprint $table) {
            $table->dropColumn('late_points');
        });
    }
};
