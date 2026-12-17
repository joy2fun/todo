<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('video_collections', function (Blueprint $table) {
            $table->unsignedInteger('opening_end_ms')->nullable()->after('path');
            $table->unsignedInteger('ending_start_ms')->nullable()->after('opening_end_ms');
        });
    }

    public function down(): void
    {
        Schema::table('video_collections', function (Blueprint $table) {
            $table->dropColumn(['opening_end_ms', 'ending_start_ms']);
        });
    }
};
