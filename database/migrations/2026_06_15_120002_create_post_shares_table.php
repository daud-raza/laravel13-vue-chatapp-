<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('post_shares', function (Blueprint $table) {
            $table->id();
            $table->foreignId('post_id')->constrained()->cascadeOnDelete();
            $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
            $table->foreignId('receiver_id')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('conversation_id')->nullable()->constrained()->nullOnDelete();
            $table->enum('share_type', ['chat', 'users', 'link']);
            $table->string('share_token', 64)->nullable()->unique(); // public link token
            $table->timestamp('expires_at')->nullable();             // optional link expiry
            $table->timestamps();

            $table->index('post_id');
            $table->index('receiver_id');
            $table->index('share_token');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('post_shares');
    }
};
