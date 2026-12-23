<?php

use App\Enums\ApplicationStatus;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_postings', function (Blueprint $table): void {
            $table->id();
            $table->string('hash', 40)->unique();
            $table->string('title');
            $table->string('company')->nullable();
            $table->string('location')->nullable();
            $table->boolean('remote')->default(false);
            $table->text('url');
            $table->string('source', 64);
            $table->string('category', 32)->index();
            $table->unsignedTinyInteger('score')->index();
            $table->string('status', 32)->default(ApplicationStatus::New->value)->index();
            $table->text('notes')->nullable();
            $table->timestamp('posted_at')->nullable()->index();
            $table->timestamp('notified_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_postings');
    }
};
