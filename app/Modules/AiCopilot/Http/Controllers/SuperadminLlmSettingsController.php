<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Modules\AiCopilot\Models\PlatformLlmSetting;
use App\Modules\AiCopilot\Services\GptClientService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class SuperadminLlmSettingsController extends Controller
{
    public function index(): View
    {
        $setting = PlatformLlmSetting::current();

        return view('superadmin.llm-settings', [
            'setting' => $setting,
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'is_enabled'             => ['nullable', 'boolean'],
            'active_provider'        => ['required', 'string', Rule::in([
                PlatformLlmSetting::PROVIDER_OLLAMA,
                PlatformLlmSetting::PROVIDER_REMOTE_API,
            ])],
            'fallback_enabled'       => ['nullable', 'boolean'],

            'ollama_enabled'         => ['nullable', 'boolean'],
            'ollama_base_url'        => ['required', 'url', 'max:255'],
            'ollama_model'           => ['required', 'string', 'max:120'],
            'ollama_timeout_seconds' => ['required', 'integer', 'min:5', 'max:300'],

            'remote_enabled'         => ['nullable', 'boolean'],
            'remote_provider_label'  => ['required', 'string', 'max:64'],
            'remote_base_url'        => ['required', 'url', 'max:255'],
            'remote_api_key'         => ['nullable', 'string', 'max:512'],
            'clear_remote_api_key'   => ['nullable', 'boolean'],
            'remote_model'           => ['required', 'string', 'max:120'],
            'remote_timeout_seconds' => ['required', 'integer', 'min:5', 'max:120'],

            'max_tokens'             => ['required', 'integer', 'min:64', 'max:8192'],
            'temperature'            => ['required', 'numeric', 'min:0', 'max:2'],
        ]);

        $setting = PlatformLlmSetting::current();

        $setting->fill([
            'is_enabled'             => $request->boolean('is_enabled'),
            'active_provider'        => $validated['active_provider'],
            'fallback_enabled'       => $request->boolean('fallback_enabled'),
            'ollama_enabled'         => $request->boolean('ollama_enabled'),
            'ollama_base_url'        => rtrim($validated['ollama_base_url'], '/'),
            'ollama_model'           => trim($validated['ollama_model']),
            'ollama_timeout_seconds' => (int) $validated['ollama_timeout_seconds'],
            'remote_enabled'         => $request->boolean('remote_enabled'),
            'remote_provider_label'  => trim($validated['remote_provider_label']),
            'remote_base_url'        => rtrim($validated['remote_base_url'], '/'),
            'remote_model'           => trim($validated['remote_model']),
            'remote_timeout_seconds' => (int) $validated['remote_timeout_seconds'],
            'max_tokens'             => (int) $validated['max_tokens'],
            'temperature'            => (float) $validated['temperature'],
            'updated_by'             => $request->user()?->id,
        ]);

        if ($request->boolean('clear_remote_api_key')) {
            $setting->setRemoteApiKey(null);
        } elseif (! empty($validated['remote_api_key'])) {
            $setting->setRemoteApiKey($validated['remote_api_key']);
        }

        $setting->save();

        return redirect()
            ->route('superadmin.llm-settings.index')
            ->with('status', __('LLM provider settings saved successfully.'));
    }

    public function testConnection(Request $request, GptClientService $client): JsonResponse
    {
        $validated = $request->validate([
            'provider'        => ['required', 'string', Rule::in([
                PlatformLlmSetting::PROVIDER_OLLAMA,
                PlatformLlmSetting::PROVIDER_REMOTE_API,
            ])],
            'ollama_base_url' => ['nullable', 'url', 'max:255'],
            'remote_base_url' => ['nullable', 'url', 'max:255'],
            'remote_api_key'  => ['nullable', 'string', 'max:512'],
        ]);

        $setting = clone PlatformLlmSetting::current();

        if (! empty($validated['ollama_base_url'])) {
            $setting->ollama_base_url = rtrim($validated['ollama_base_url'], '/');
        }
        if (! empty($validated['remote_base_url'])) {
            $setting->remote_base_url = rtrim($validated['remote_base_url'], '/');
        }
        if (! empty($validated['remote_api_key'])) {
            $setting->setRemoteApiKey($validated['remote_api_key']);
        }

        $result = $client->testConnection($validated['provider'], $setting);

        return response()->json($result, $result['ok'] ? 200 : 422);
    }
}
