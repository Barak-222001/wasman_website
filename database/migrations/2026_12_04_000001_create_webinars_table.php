<?php
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('webinars', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->text('summary')->nullable();
            $table->string('speaker')->nullable();
            $table->dateTime('starts_at')->nullable();
            $table->string('status', 20)->default('draft')->index();
            $table->boolean('is_featured')->default(false)->index();
            $table->timestamp('featured_at')->nullable();
            $table->string('flyer_path')->nullable();
            $table->string('video_path')->nullable();
            $table->text('video_url')->nullable();
            $table->text('join_url')->nullable();
            $table->timestamps();
        });
    }
    public function down(): void { Schema::dropIfExists('webinars'); }
};
