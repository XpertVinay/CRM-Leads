<?php

/**
 * RELX AI Copilot Configuration
 *
 * Set environment variables in your .env file:
 *   AI_COPILOT_ENABLED=true
 *   OPENAI_API_KEY=sk-...
 *   OPENAI_MODEL=gpt-4o-mini
 */

return [

    /*
    |--------------------------------------------------------------------------
    | Master Enable Switch
    |--------------------------------------------------------------------------
    | Disable the entire copilot UI and backend without touching any code.
    | Can also be gated per subscription plan via plan_quota_service.
    */
    'enabled' => env('AI_COPILOT_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | AI Provider
    |--------------------------------------------------------------------------
    | Default provider ('remote_api' | 'ollama'). Superadmin can override this
    | at runtime from /superadmin/llm-settings.
    */
    'provider' => env('AI_PROVIDER', 'remote_api'),
    'fallback_enabled' => env('AI_FALLBACK_ENABLED', true),

    /*
    |--------------------------------------------------------------------------
    | Remote OpenAI-Compatible API Defaults
    |--------------------------------------------------------------------------
    */
    'openai' => [
        'enabled'     => env('AI_REMOTE_ENABLED', true),
        'base_url'    => env('OPENAI_BASE_URL', 'https://api.openai.com/v1'),
        'api_key'     => env('OPENAI_API_KEY'),
        'model'       => env('OPENAI_MODEL', 'gpt-4o-mini'),
        'max_tokens'  => (int) env('OPENAI_MAX_TOKENS', 800),
        'temperature' => (float) env('OPENAI_TEMPERATURE', 0.3),
        'timeout'     => (int) env('OPENAI_TIMEOUT', 25),
    ],

    /*
    |--------------------------------------------------------------------------
    | Ollama (Local / Self-Hosted) Defaults
    |--------------------------------------------------------------------------
    */
    'ollama' => [
        'enabled'  => env('OLLAMA_ENABLED', false),
        'base_url' => env('OLLAMA_BASE_URL', 'http://127.0.0.1:11434'),
        'model'    => env('OLLAMA_MODEL', 'llama3.2'),
        'timeout'  => (int) env('OLLAMA_TIMEOUT', 45),
    ],

    /*
    |--------------------------------------------------------------------------
    | Conversation Memory
    |--------------------------------------------------------------------------
    */
    'memory' => [
        'driver'       => env('COPILOT_MEMORY_DRIVER', 'database'), // 'database' | 'redis'
        'max_messages' => (int) env('COPILOT_MAX_MESSAGES', 20),
    ],

    /*
    |--------------------------------------------------------------------------
    | Rate Limiting
    |--------------------------------------------------------------------------
    | Applied on the /ajax/ai-copilot/chat endpoint.
    */
    'rate_limit' => [
        'messages_per_minute' => (int) env('COPILOT_RATE_LIMIT', 30),
    ],

    /*
    |--------------------------------------------------------------------------
    | Feature Flags
    |--------------------------------------------------------------------------
    | Granularly enable/disable individual copilot capabilities.
    | Set 'execute_actions' to false in staging until RBAC is verified.
    */
    'features' => [
        'voice_input'      => env('COPILOT_VOICE_INPUT', true),
        'navigation'       => env('COPILOT_NAVIGATION', true),
        'execute_actions'  => env('COPILOT_EXECUTE_ACTIONS', true),
        'analytics_agent'  => env('COPILOT_ANALYTICS_AGENT', true),
        'campaign_advisor' => env('COPILOT_CAMPAIGN_ADVISOR', true),
        'conversation_history' => env('COPILOT_HISTORY', true),
    ],

];
