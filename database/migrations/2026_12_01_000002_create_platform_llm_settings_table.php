<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('platform_llm_settings', function (Blueprint $table): void {
            $table->id();
            $table->boolean('is_enabled')->default(true);
            $table->string('active_provider', 32)->default('remote_api'); // 'ollama' | 'remote_api'
            $table->boolean('fallback_enabled')->default(true);

            // Ollama (local / self-hosted)
            $table->boolean('ollama_enabled')->default(false);
            $table->string('ollama_base_url', 255)->default('http://127.0.0.1:11434');
            $table->string('ollama_model', 120)->default('llama3.2');
            $table->unsignedSmallInteger('ollama_timeout_seconds')->default(45);

            // Remote API (OpenAI or OpenAI-compatible: OpenRouter, Groq, Together, etc.)
            $table->boolean('remote_enabled')->default(true);
            $table->string('remote_provider_label', 64)->default('openai');
            $table->string('remote_base_url', 255)->default('https://api.openai.com/v1');
            $table->text('remote_api_key_encrypted')->nullable();
            $table->string('remote_model', 120)->default('gpt-4o-mini');
            $table->unsignedSmallInteger('remote_timeout_seconds')->default(25);

            // Generation parameters
            $table->unsignedSmallInteger('max_tokens')->default(800);
            $table->decimal('temperature', 3, 2)->default(0.30);

            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('platform_llm_settings');
    }
};
