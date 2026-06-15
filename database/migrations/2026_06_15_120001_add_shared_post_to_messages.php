<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Allow messages to reference a shared post (no content cloning).
        Schema::table('messages', function (Blueprint $table) {
            $table->foreignId('shared_post_id')->nullable()->after('type')
                ->constrained('posts')->nullOnDelete();
            $table->index('shared_post_id');
        });

        // Extend the type enum to include 'post' (shared-post message).
        DB::statement("ALTER TABLE messages MODIFY COLUMN type ENUM('text','image','file','post') NOT NULL DEFAULT 'text'");
    }

    public function down(): void
    {
        Schema::table('messages', function (Blueprint $table) {
            $table->dropForeign(['shared_post_id']);
            $table->dropColumn('shared_post_id');
        });
        DB::statement("ALTER TABLE messages MODIFY COLUMN type ENUM('text','image','file') NOT NULL DEFAULT 'text'");
    }
};
