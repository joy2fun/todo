<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['video_collection_id']);

            $table->foreign('video_collection_id')
                ->references('id')
                ->on('video_collections')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropForeign(['video_collection_id']);

            $table->foreign('video_collection_id')
                ->references('id')
                ->on('video_collections')
                ->nullOnDelete();
        });
    }
};
