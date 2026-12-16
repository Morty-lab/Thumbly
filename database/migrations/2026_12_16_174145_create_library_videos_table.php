<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('library_videos', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('sequence_title')->nullable();
            $table->string('thumbnail_path')->nullable();
            $table->longText('transcript');

            // Filled in by the AI indexer so matching never has to re-read full transcripts.
            $table->string('topic')->nullable();
            $table->json('keywords')->nullable();
            $table->text('summary')->nullable();
            $table->string('index_status')->default('pending'); // pending | indexed | failed
            $table->text('index_error')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('library_videos');
    }
};
