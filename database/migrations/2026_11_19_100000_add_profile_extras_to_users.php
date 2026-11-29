<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('username_changed_at')->nullable();
            $table->string('bio', 300)->nullable();
            $table->string('play_style', 30)->nullable();
            $table->string('favorite_class', 40)->nullable();
            $table->boolean('show_characters')->default(true);
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['username_changed_at', 'bio', 'play_style', 'favorite_class', 'show_characters']);
        });
    }
};
