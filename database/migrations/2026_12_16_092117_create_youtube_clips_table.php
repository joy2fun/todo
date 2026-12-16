<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('youtube_clips', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('youtube_clip_playlist_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('video_id');
            $table->string('url');
            $table->decimal('start', 10, 3)->default(0);
            $table->decimal('end', 10, 3)->nullable();
            $table->string('title')->nullable();
            $table->text('description')->nullable();
            $table->integer('sort_order')->default(0);
            $table->timestamps();

            $table->index(['youtube_clip_playlist_id', 'sort_order']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('youtube_clips');
    }
};
