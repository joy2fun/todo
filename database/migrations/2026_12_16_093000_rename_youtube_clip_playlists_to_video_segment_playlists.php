<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::rename('youtube_clip_playlists', 'video_segment_playlists');
            Schema::rename('youtube_clips', 'video_segments');

            Schema::table('video_segments', function (Blueprint $table): void {
                $table->renameColumn('youtube_clip_playlist_id', 'video_segment_playlist_id');
                $table->unsignedBigInteger('video_collection_id')->nullable()->after('video_segment_playlist_id');
                $table->unsignedBigInteger('segment_id')->nullable()->after('video_id');
                $table->index('segment_id');
            });
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }

    public function down(): void
    {
        Schema::disableForeignKeyConstraints();

        try {
            Schema::table('video_segments', function (Blueprint $table): void {
                $table->dropIndex(['segment_id']);
                $table->dropColumn(['segment_id', 'video_collection_id']);
                $table->renameColumn('video_segment_playlist_id', 'youtube_clip_playlist_id');
            });

            Schema::rename('video_segments', 'youtube_clips');
            Schema::rename('video_segment_playlists', 'youtube_clip_playlists');
        } finally {
            Schema::enableForeignKeyConstraints();
        }
    }
};
