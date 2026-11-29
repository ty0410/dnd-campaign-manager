<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('characters', 'speed')) {
            Schema::table('characters', function (Blueprint $table) {
                $table->unsignedSmallInteger('speed')->default(30);
            });
        }

        // Velocidad base por raza para las fichas que ya existían.
        DB::table('characters')->whereIn('race_index', ['dwarf', 'halfling', 'gnome'])->update(['speed' => 25]);
        DB::table('characters')->where('subrace_index', 'wood-elf')->update(['speed' => 35]);
    }

    public function down(): void
    {
        if (Schema::hasColumn('characters', 'speed')) {
            Schema::table('characters', function (Blueprint $table) {
                $table->dropColumn('speed');
            });
        }
    }
};
