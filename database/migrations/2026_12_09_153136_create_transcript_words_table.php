<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('transcript_words', function (Blueprint $table) {
            $table->id();
            $table->foreignId('video_id')->constrained('videos')->cascadeOnDelete();
            $table->foreignId('segment_id')->nullable()->constrained('transcript_segments')->nullOnDelete();
            $table->string('word');
            $table->string('normalized_word');
            $table->unsignedBigInteger('start_ms');
            $table->unsignedBigInteger('end_ms');

            $table->index('normalized_word');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('transcript_words');
    }
};
