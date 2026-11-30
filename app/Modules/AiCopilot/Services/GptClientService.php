<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Services;

use App\Modules\AiCopilot\Models\PlatformLlmSetting;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

/**
 * GptClientService
 *
 * Unified LLM client supporting both:
 *  - Ollama (local / self-hosted via /api/chat)
 *  - Remote OpenAI-compatible APIs (OpenAI, OpenRouter, Groq, etc. via /chat/completions)
 *
 * Reads active provider, credentials, model, and fallback policy from
 * PlatformLlmSetting::current() (configured by Superadmin).
 */
class GptClientService
{
    /**
     * Send a chat completion request using Superadmin's configured LLM provider(s).
     *
     * @param  array{role: string, content: string}[]  $messages
     */
    public function chat(array $messages, ?string $systemPrompt = null): string
    {
        $setting = PlatformLlmSetting::current();

        if (! $setting->is_enabled) {
            return 'AI LLM responses are currently disabled by the platform administrator.';
        }

        $formattedMessages = $this->buildMessages($messages, $systemPrompt);
        $providerOrder     = $this->resolveProviderOrder($setting);

        if (empty($providerOrder)) {
            Log::warning('[AiCopilot] No LLM provider is enabled or configured.');
            return 'AI Copilot is not configured. Please ask the Superadmin to configure Ollama or a Remote API key.';
        }

        foreach ($providerOrder as $provider) {
            $result = $provider === PlatformLlmSetting::PROVIDER_OLLAMA
                ? $this->callOllama($setting, $formattedMessages)
                : $this->callRemoteApi($setting, $formattedMessages);

            if ($result !== null) {
                return $result;
            }
        }

        return 'I encountered an issue reaching the configured AI provider. Please try again shortly.';
    }

    /**
     * Classify intent using a structured prompt.
     */
    public function classifyIntent(string $userMessage, array $possibleIntents): ?string
    {
        $intentList = implode(', ', $possibleIntents);
        $prompt = "You are an intent classifier for a CRM assistant. Given the user message, return ONLY the most relevant intent from this list: [{$intentList}]. If none match, return 'general_query'. Return only the intent name, nothing else.";

        $response = $this->chat([
            ['role' => 'user', 'content' => $userMessage],
        ], $prompt);

        $cleaned = strtolower(trim(strip_tags($response)));

        return in_array($cleaned, array_map('strtolower', $possibleIntents), true)
            ? $cleaned
            : 'general_query';
    }

    /**
     * Test connectivity to Ollama or the Remote API (used by Superadmin UI).
     *
     * @return array{ok: bool, message: string, models?: string[]}
     */
    public function testConnection(string $provider, PlatformLlmSetting $setting): array
    {
        if ($provider === PlatformLlmSetting::PROVIDER_OLLAMA) {
            $baseUrl = rtrim($setting->ollama_base_url, '/');
            if ($baseUrl === '') {
                return ['ok' => false, 'message' => 'Ollama Base URL is empty.'];
            }

            $lastError = null;
            foreach ($this->ollamaCandidateUrls($baseUrl) as $candidateUrl) {
                try {
                    $response = Http::timeout(min(15, max(5, $setting->ollama_timeout_seconds)))
                        ->get("{$candidateUrl}/api/tags");

                    if ($response->failed()) {
                        $lastError = "Ollama at {$candidateUrl} returned HTTP {$response->status()}.";
                        continue;
                    }

                    $models = collect($response->json('models', []))
                        ->pluck('name')
                        ->filter()
                        ->values()
                        ->all();

                    $count = count($models);
                    $note  = $candidateUrl !== $baseUrl
                        ? " (via Docker host {$candidateUrl})"
                        : '';

                    return [
                        'ok'      => true,
                        'message' => "Connected to Ollama at {$candidateUrl}{$note} ({$count} model(s) available).",
                        'models'  => $models,
                    ];
                } catch (\Throwable $e) {
                    $lastError = 'Could not reach Ollama: ' . $e->getMessage();
                }
            }

            return [
                'ok'      => false,
                'message' => $lastError ?? 'Could not reach Ollama.',
            ];
        }

        // Remote OpenAI-compatible API
        $baseUrl = rtrim($setting->remote_base_url, '/');
        $apiKey  = $setting->getRemoteApiKey();

        if ($baseUrl === '' || $apiKey === '') {
            return ['ok' => false, 'message' => 'Remote Base URL or API key is missing.'];
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(min(15, max(5, $setting->remote_timeout_seconds)))
                ->get("{$baseUrl}/models");

            if ($response->failed()) {
                return [
                    'ok'      => false,
                    'message' => "Remote API returned HTTP {$response->status()}: " . ($response->json('error.message') ?? 'Request failed'),
                ];
            }

            $models = collect($response->json('data', []))
                ->pluck('id')
                ->filter()
                ->take(25)
                ->values()
                ->all();

            return [
                'ok'      => true,
                'message' => "Connected to {$baseUrl} successfully.",
                'models'  => $models,
            ];
        } catch (\Throwable $e) {
            return [
                'ok'      => false,
                'message' => 'Could not reach Remote API: ' . $e->getMessage(),
            ];
        }
    }

    /**
     * Determine ordered list of providers to attempt.
     *
     * @return string[]
     */
    private function resolveProviderOrder(PlatformLlmSetting $setting): array
    {
        $ollamaReady = $setting->ollama_enabled && trim($setting->ollama_base_url) !== '' && trim($setting->ollama_model) !== '';
        $remoteReady = $setting->remote_enabled && trim($setting->remote_base_url) !== '' && $setting->hasRemoteApiKey() && trim($setting->remote_model) !== '';

        $order = [];

        if ($setting->active_provider === PlatformLlmSetting::PROVIDER_OLLAMA) {
            if ($ollamaReady) {
                $order[] = PlatformLlmSetting::PROVIDER_OLLAMA;
            }
            if ($setting->fallback_enabled && $remoteReady) {
                $order[] = PlatformLlmSetting::PROVIDER_REMOTE_API;
            }
        } else {
            if ($remoteReady) {
                $order[] = PlatformLlmSetting::PROVIDER_REMOTE_API;
            }
            if ($setting->fallback_enabled && $ollamaReady) {
                $order[] = PlatformLlmSetting::PROVIDER_OLLAMA;
            }
        }

        return $order;
    }

    private function callOllama(PlatformLlmSetting $setting, array $messages): ?string
    {
        $baseUrl = rtrim($setting->ollama_base_url, '/');

        foreach ($this->ollamaCandidateUrls($baseUrl) as $candidateUrl) {
            try {
                $response = Http::timeout(max(5, $setting->ollama_timeout_seconds))
                    ->post("{$candidateUrl}/api/chat", [
                        'model'    => $setting->ollama_model,
                        'messages' => $messages,
                        'stream'   => false,
                        'options'  => [
                            'temperature' => $setting->temperature,
                            'num_predict' => $setting->max_tokens,
                        ],
                    ]);

                if ($response->failed()) {
                    Log::warning('[AiCopilot] Ollama API error', [
                        'url'    => $candidateUrl,
                        'status' => $response->status(),
                        'body'   => $response->body(),
                    ]);
                    continue;
                }

                $content = $response->json('message.content');
                if (is_string($content) && trim($content) !== '') {
                    return $content;
                }
            } catch (\Throwable $e) {
                Log::warning('[AiCopilot] Ollama call failed', [
                    'url'   => $candidateUrl,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return null;
    }

    /**
     * When running inside Docker, localhost/127.0.0.1 refers to the container.
     * Automatically include host.docker.internal as a fallback candidate.
     *
     * @return string[]
     */
    private function ollamaCandidateUrls(string $baseUrl): array
    {
        $candidates = [$baseUrl];

        $host = parse_url($baseUrl, PHP_URL_HOST);
        if (in_array($host, ['localhost', '127.0.0.1'], true)) {
            $dockerUrl = preg_replace(
                '/^(https?:\/\/)(localhost|127\.0\.0\.1)(:\d+)?/i',
                '$1host.docker.internal$3',
                $baseUrl,
            );
            if (is_string($dockerUrl) && $dockerUrl !== '' && $dockerUrl !== $baseUrl) {
                $candidates[] = $dockerUrl;
            }
        }

        return $candidates;
    }

    private function callRemoteApi(PlatformLlmSetting $setting, array $messages): ?string
    {
        $baseUrl = rtrim($setting->remote_base_url, '/');
        $apiKey  = $setting->getRemoteApiKey();

        if ($apiKey === '') {
            return null;
        }

        try {
            $response = Http::withToken($apiKey)
                ->timeout(max(5, $setting->remote_timeout_seconds))
                ->post("{$baseUrl}/chat/completions", [
                    'model'       => $setting->remote_model,
                    'max_tokens'  => $setting->max_tokens,
                    'temperature' => $setting->temperature,
                    'messages'    => $messages,
                ]);

            if ($response->failed()) {
                Log::error('[AiCopilot] Remote LLM API error', [
                    'status' => $response->status(),
                    'body'   => $response->body(),
                ]);
                return null;
            }

            $content = $response->json('choices.0.message.content');
            return is_string($content) && trim($content) !== '' ? $content : null;
        } catch (\Throwable $e) {
            Log::error('[AiCopilot] Remote LLM call failed', ['error' => $e->getMessage()]);
            return null;
        }
    }

    private function buildMessages(array $messages, ?string $systemPrompt): array
    {
        $result = [];

        if ($systemPrompt) {
            $result[] = ['role' => 'system', 'content' => $systemPrompt];
        }

        foreach ($messages as $msg) {
            $result[] = ['role' => $msg['role'], 'content' => $msg['content']];
        }

        return $result;
    }
}
