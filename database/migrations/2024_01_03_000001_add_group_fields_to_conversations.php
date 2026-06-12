<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Extend the type enum to allow 'group' (was enum('direct') only).
        // Raw ALTER avoids needing doctrine/dbal for enum changes.
        DB::statement("ALTER TABLE conversations MODIFY COLUMN type ENUM('direct','group') NOT NULL DEFAULT 'direct'");

        Schema::table('conversations', function (Blueprint $table) {
            // Group metadata — null for direct conversations.
            $table->string('name')->nullable()->after('type');
            $table->text('description')->nullable()->after('name');
            $table->string('avatar')->nullable()->after('description');
        });

        Schema::table('conversation_participants', function (Blueprint $table) {
            // Per-member admin flag. The group creator is admin on creation;
            // tracking it on the pivot (rather than relying solely on
            // conversations.created_by) supports transferring/multiple admins
            // and survives the creator's account being deleted.
            $table->boolean('is_admin')->default(false)->after('wallpaper');
        });
    }

    public function down(): void
    {
        Schema::table('conversations', function (Blueprint $table) {
            $table->dropColumn(['name', 'description', 'avatar']);
        });

        Schema::table('conversation_participants', function (Blueprint $table) {
            $table->dropColumn('is_admin');
        });
    }
};
