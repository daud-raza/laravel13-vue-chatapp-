<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('conversation_participants', function (Blueprint $table) {
            // Per-user-per-conversation chat wallpaper. Holds either a predefined
            // wallpaper key (e.g. "emerald") or a stored upload path (e.g.
            // "wallpapers/abc.jpg"). Null = app default.
            $table->string('wallpaper')->nullable()->after('left_at');
        });
    }

    public function down(): void
    {
        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->dropColumn('wallpaper');
        });
    }
};
