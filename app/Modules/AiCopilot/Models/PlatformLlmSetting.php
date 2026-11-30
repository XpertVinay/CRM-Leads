<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

class PlatformLlmSetting extends Model
{
    public const CACHE_KEY_CURRENT = 'platform_llm_settings.current';

    public const PROVIDER_OLLAMA = 'ollama';
    public const PROVIDER_REMOTE_API = 'remote_api';

    protected $fillable = [
        'is_enabled',
        'active_provider',
        'fallback_enabled',
        'ollama_enabled',
        'ollama_base_url',
        'ollama_model',
        'ollama_timeout_seconds',
        'remote_enabled',
        'remote_provider_label',
        'remote_base_url',
        'remote_api_key_encrypted',
        'remote_model',
        'remote_timeout_seconds',
        'max_tokens',
        'temperature',
        'updated_by',
    ];

    protected $hidden = [
        'remote_api_key_encrypted',
    ];

    protected function casts(): array
    {
        return [
            'is_enabled'             => 'boolean',
            'fallback_enabled'       => 'boolean',
            'ollama_enabled'         => 'boolean',
            'ollama_timeout_seconds' => 'integer',
            'remote_enabled'         => 'boolean',
            'remote_timeout_seconds' => 'integer',
            'max_tokens'             => 'integer',
            'temperature'            => 'float',
        ];
    }

    protected static function booted(): void
    {
        static::saved(static function (): void {
            static::flushCache();
        });

        static::deleted(static function (): void {
            static::flushCache();
        });
    }

    public static function flushCache(): void
    {
        Cache::forget(self::CACHE_KEY_CURRENT);
    }

    public static function current(): self
    {
        if (! Schema::hasTable('platform_llm_settings')) {
            return new self(self::defaults());
        }

        $cached = Cache::get(self::CACHE_KEY_CURRENT);
        if ($cached instanceof self) {
            return $cached;
        }

        $record = static::query()->orderBy('id')->first();
        if (! $record instanceof self) {
            $record = static::query()->create(self::defaults());
        }

        Cache::put(self::CACHE_KEY_CURRENT, $record, 3600);

        return $record;
    }

    /**
     * @return array<string, mixed>
     */
    public static function defaults(): array
    {
        return [
            'is_enabled'               => (bool) config('ai-copilot.enabled', true),
            'active_provider'          => config('ai-copilot.provider', self::PROVIDER_REMOTE_API) === self::PROVIDER_OLLAMA
                ? self::PROVIDER_OLLAMA
                : self::PROVIDER_REMOTE_API,
            'fallback_enabled'         => (bool) config('ai-copilot.fallback_enabled', true),
            'ollama_enabled'           => (bool) config('ai-copilot.ollama.enabled', false),
            'ollama_base_url'          => (string) (config('ai-copilot.ollama.base_url') ?? 'http://127.0.0.1:11434'),
            'ollama_model'             => (string) (config('ai-copilot.ollama.model') ?? 'llama3.2'),
            'ollama_timeout_seconds'   => (int) (config('ai-copilot.ollama.timeout') ?? 45),
            'remote_enabled'           => (bool) config('ai-copilot.openai.enabled', true),
            'remote_provider_label'    => 'openai',
            'remote_base_url'          => (string) (config('ai-copilot.openai.base_url') ?? 'https://api.openai.com/v1'),
            'remote_api_key_encrypted' => null,
            'remote_model'             => (string) (config('ai-copilot.openai.model') ?? 'gpt-4o-mini'),
            'remote_timeout_seconds'   => (int) (config('ai-copilot.openai.timeout') ?? 25),
            'max_tokens'               => (int) (config('ai-copilot.openai.max_tokens') ?? 800),
            'temperature'              => (float) (config('ai-copilot.openai.temperature') ?? 0.3),
        ];
    }

    public function setRemoteApiKey(?string $plainKey): void
    {
        $trimmed = $plainKey !== null ? trim($plainKey) : '';
        $this->remote_api_key_encrypted = $trimmed !== ''
            ? Crypt::encryptString($trimmed)
            : null;
    }

    public function getRemoteApiKey(): string
    {
        if (! empty($this->remote_api_key_encrypted)) {
            try {
                return Crypt::decryptString($this->remote_api_key_encrypted);
            } catch (\Throwable $e) {
                Log::warning('[AiCopilot] Failed to decrypt stored remote LLM API key', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return (string) (config('ai-copilot.openai.api_key') ?? '');
    }

    public function hasRemoteApiKey(): bool
    {
        return $this->getRemoteApiKey() !== '';
    }

    public function maskedRemoteApiKey(): ?string
    {
        $key = $this->getRemoteApiKey();
        if ($key === '') {
            return null;
        }

        $len = strlen($key);
        if ($len <= 8) {
            return str_repeat('•', $len);
        }

        return substr($key, 0, 4) . str_repeat('•', max(4, $len - 8)) . substr($key, -4);
    }

    public function updatedByUser(): BelongsTo
    {
        return $this->belongsTo(User::class, 'updated_by');
    }
}
