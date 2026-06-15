<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('statuses', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->enum('type', ['text', 'image', 'link'])->default('text');
            $table->text('content')->nullable();          // text body / caption / link url
            $table->string('media_path')->nullable();      // stored image path (image type)
            $table->string('disk')->default('public');
            $table->string('background')->nullable();       // bg color/gradient for text status
            $table->timestamp('expires_at');
            $table->timestamps();

            $table->index('user_id');
            $table->index('expires_at');                    // feed excludes expired efficiently
            $table->index(['user_id', 'expires_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('statuses');
    }
};
