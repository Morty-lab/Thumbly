<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('analyses', function (Blueprint $table) {
            $table->id();
            $table->string('title')->nullable();
            $table->string('source_name')->nullable(); // uploaded file name, if any
            $table->longText('transcript');

            $table->string('status')->default('queued'); // queued | processing | completed | failed
            // Per-step state: {summary|local|youtube: {status, error, provider, finished_at}}
            $table->json('steps')->nullable();

            $table->json('summary')->nullable();
            $table->json('local_results')->nullable();
            $table->json('youtube_results')->nullable();
            $table->text('error')->nullable();

            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('analyses');
    }
};
