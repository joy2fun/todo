<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->foreignId('video_collection_id')
                ->nullable()
                ->after('id')
                ->constrained('video_collections')
                ->nullOnDelete();
        });

        if (DB::table('videos')->whereNull('video_collection_id')->exists()) {
            $collectionId = DB::table('video_collections')->insertGetId([
                'title' => '好奇猴乔治',
                'path' => '好奇猴乔治',
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            DB::table('videos')
                ->whereNull('video_collection_id')
                ->update(['video_collection_id' => $collectionId]);
        }
    }

    public function down(): void
    {
        Schema::table('videos', function (Blueprint $table) {
            $table->dropConstrainedForeignId('video_collection_id');
        });
    }
};
