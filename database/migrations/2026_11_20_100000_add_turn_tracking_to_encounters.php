<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('encounters', function (Blueprint $table) {
            // Ronda actual (0 = el combate aún no ha empezado) y combatiente que tiene el turno.
            $table->unsignedSmallInteger('round')->default(0);
            $table->unsignedBigInteger('current_combatant_id')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('encounters', function (Blueprint $table) {
            $table->dropColumn(['round', 'current_combatant_id']);
        });
    }
};
