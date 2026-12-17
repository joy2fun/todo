<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('playback_history', function (Blueprint $table) {
            $table->id();
            $table->string('path', 2048);
            $table->char('path_hash', 64)->unique();
            $table->timestamp('used_at')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('playback_history');
    }
};
