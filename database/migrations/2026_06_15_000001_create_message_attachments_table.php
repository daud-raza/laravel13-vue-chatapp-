<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('message_attachments', function (Blueprint $table) {
            $table->id();
            $table->foreignId('message_id')->constrained()->cascadeOnDelete();
            $table->string('disk')->default('public');
            $table->string('path');                  // storage path on the disk
            $table->string('original_name');         // user-facing filename
            $table->string('mime_type');
            $table->string('kind');                  // 'image' | 'file' (PDF, etc.)
            $table->unsignedBigInteger('size');      // bytes
            $table->unsignedInteger('width')->nullable();   // images only
            $table->unsignedInteger('height')->nullable();  // images only
            $table->timestamps();

            $table->index('message_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('message_attachments');
    }
};
