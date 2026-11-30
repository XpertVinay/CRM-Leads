<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Organization;
use App\Models\User;
use App\Modules\AiCopilot\DTOs\CopilotContext;
use App\Modules\AiCopilot\Knowledge\CrmKnowledgeBase;
use App\Modules\AiCopilot\Knowledge\HinglishDictionary;
use App\Modules\AiCopilot\Livewire\AiCopilotWidget;
use App\Modules\AiCopilot\Models\PlatformLlmSetting;
use App\Modules\AiCopilot\Services\AiOrchestratorService;
use App\Modules\AiCopilot\Services\GptClientService;
use App\Modules\AiCopilot\Services\IntentClassifierService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Route;
use Livewire\Livewire;
use Tests\TestCase;

class AiCopilotTest extends TestCase
{
    use RefreshDatabase;

    public function test_hinglish_dictionary_normalizes_phrases(): void
    {
        $this->assertStringContainsString('pending leads', HinglishDictionary::normalize('pending leads dikhao'));
        $this->assertStringContainsString('create tracking link', HinglishDictionary::normalize('Instagram ke liye link banao'));
        $this->assertStringContainsString('create follow-up', HinglishDictionary::normalize('aaj follow up karo'));
        $this->assertTrue(HinglishDictionary::detectsHinglish('mere pending leads dikhao'));
    }

    public function test_all_knowledge_base_routes_exist_in_application(): void
    {
        foreach (array_keys(CrmKnowledgeBase::routes()) as $routeName) {
            $this->assertTrue(
                Route::has($routeName),
                "KnowledgeBase route [{$routeName}] does not exist in routes/web.php"
            );
        }

        foreach (CrmKnowledgeBase::navigationIntents() as $keyword => $nav) {
            $this->assertTrue(
                Route::has($nav['route']),
                "Navigation intent [{$keyword}] points to missing route [{$nav['route']}]"
            );
        }
    }

    public function test_intent_classifier_routes_core_intents_without_llm(): void
    {
        $classifier = app(IntentClassifierService::class);

        $this->assertSame('navigation', $classifier->classify('Take me to my campaign performance'));
        $this->assertSame('create_tracking_link', $classifier->classify('Create a tracking link for my Instagram campaign'));
        $this->assertSame('lead_query', $classifier->classify('Show me my pending leads'));
        $this->assertSame('follow_up_query', $classifier->classify("Show me today's pending follow-ups"));
        $this->assertSame('analytics_query', $classifier->classify('What is our conversion rate?'));
        $this->assertSame('onboarding', $classifier->classify('Help me get started with setup guide'));
        $this->assertSame('product_guide', $classifier->classify('Explain how to move a lead to Payment Pending'));
    }

    public function test_orchestrator_handles_navigation_and_faq_and_persists_memory(): void
    {
        $user = User::factory()->create();
        $org  = Organization::create([
            'name' => 'Test Org',
            'slug' => 'test-org',
            'owner_user_id' => $user->id,
        ]);

        $context = new CopilotContext(
            user: $user,
            organization: $org,
            currentRoute: 'dashboard',
            currentUrl: '/dashboard',
            locale: 'en',
            sessionId: 'test_session_123',
            userPermissions: ['leads.view', 'tracking_links.create', 'follow_ups.view', 'deals.view'],
            isSuperadmin: false,
        );

        /** @var AiOrchestratorService $orchestrator */
        $orchestrator = app(AiOrchestratorService::class);

        $navResponse = $orchestrator->process('Take me to my campaign performance', $context);
        $this->assertSame('navigate', $navResponse->type);
        $this->assertSame('analytics.attribution', $navResponse->action['route']);

        $faqResponse = $orchestrator->process('How to move a lead to Payment Pending?', $context);
        $this->assertSame('text', $faqResponse->type);
        $this->assertStringContainsString('Payment Pending', $faqResponse->message);

        $this->assertDatabaseHas('ai_copilot_conversations', [
            'session_id' => 'test_session_123',
            'user_id'    => $user->id,
        ]);
        $this->assertDatabaseCount('ai_copilot_messages', 4);
    }

    public function test_rbac_blocks_unauthorized_tracking_link_creation(): void
    {
        $user = User::factory()->create();
        $org  = Organization::create([
            'name' => 'Test Org',
            'slug' => 'test-org-rbac',
            'owner_user_id' => $user->id,
        ]);

        $context = new CopilotContext(
            user: $user,
            organization: $org,
            currentRoute: 'dashboard',
            currentUrl: '/dashboard',
            locale: 'en',
            sessionId: 'test_rbac_session',
            userPermissions: ['leads.view'], // No tracking_links.create
            isSuperadmin: false,
        );

        /** @var AiOrchestratorService $orchestrator */
        $orchestrator = app(AiOrchestratorService::class);
        $response     = $orchestrator->process('Create a tracking link for Instagram', $context);

        $this->assertFalse($response->success);
        $this->assertSame('error', $response->type);
    }

    public function test_livewire_copilot_widget_renders_and_sends_message(): void
    {
        $user = User::factory()->create();
        $org  = Organization::create([
            'name' => 'Widget Org',
            'slug' => 'widget-org',
            'owner_user_id' => $user->id,
        ]);

        $this->actingAs($user);

        Livewire::test(AiCopilotWidget::class, ['organizationId' => $org->id])
            ->assertSet('isOpen', false)
            ->call('toggleOpen')
            ->assertSet('isOpen', true)
            ->set('inputMessage', 'How to add a sales rep?')
            ->call('sendMessage')
            ->call('processMessage', 'How to add a sales rep?')
            ->assertSee('Product Guide');
    }

    public function test_superadmin_can_configure_ollama_and_encrypted_remote_api_key(): void
    {
        $regularUser = User::factory()->create(['is_superadmin' => false]);
        $this->actingAs($regularUser)
            ->get(route('superadmin.llm-settings.index'))
            ->assertForbidden();

        $superadmin = User::factory()->create(['is_superadmin' => true]);
        $this->actingAs($superadmin)
            ->get(route('superadmin.llm-settings.index'))
            ->assertOk()
            ->assertSee('AI & LLM Settings');

        $this->actingAs($superadmin)
            ->put(route('superadmin.llm-settings.update'), [
                'is_enabled'             => '1',
                'active_provider'        => 'ollama',
                'fallback_enabled'       => '1',
                'ollama_enabled'         => '1',
                'ollama_base_url'        => 'http://localhost:11434/',
                'ollama_model'           => 'llama3.2',
                'ollama_timeout_seconds' => 45,
                'remote_enabled'         => '1',
                'remote_provider_label'  => 'openai',
                'remote_base_url'        => 'https://api.openai.com/v1/',
                'remote_api_key'         => 'sk-test-secret-key-1234',
                'remote_model'           => 'gpt-4o-mini',
                'remote_timeout_seconds' => 25,
                'max_tokens'             => 700,
                'temperature'            => 0.25,
            ])
            ->assertRedirect(route('superadmin.llm-settings.index'));

        $setting = PlatformLlmSetting::current();
        $this->assertSame('ollama', $setting->active_provider);
        $this->assertTrue($setting->ollama_enabled);
        $this->assertSame('http://localhost:11434', $setting->ollama_base_url);
        $this->assertSame('sk-test-secret-key-1234', $setting->getRemoteApiKey());
        $this->assertNotSame('sk-test-secret-key-1234', $setting->remote_api_key_encrypted);
    }

    public function test_gpt_client_uses_ollama_and_falls_back_to_remote_api(): void
    {
        $setting = PlatformLlmSetting::current();
        $setting->fill([
            'is_enabled'       => true,
            'active_provider'  => PlatformLlmSetting::PROVIDER_OLLAMA,
            'fallback_enabled' => true,
            'ollama_enabled'   => true,
            'ollama_base_url'  => 'http://127.0.0.1:11434',
            'ollama_model'     => 'llama3.2',
            'remote_enabled'   => true,
            'remote_base_url'  => 'https://api.openai.com/v1',
            'remote_model'     => 'gpt-4o-mini',
        ]);
        $setting->setRemoteApiKey('sk-remote-fallback-9999');
        $setting->save();

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => Http::sequence()
                ->push(['message' => ['content' => 'Hello from Ollama!']], 200)
                ->push([], 500),
            'https://api.openai.com/v1/chat/completions' => Http::response([
                'choices' => [['message' => ['content' => 'Hello from Remote Fallback!']]],
            ], 200),
        ]);

        $client = app(GptClientService::class);

        // 1. Primary Ollama succeeds
        $this->assertSame('Hello from Ollama!', $client->chat([['role' => 'user', 'content' => 'Hi']]));

        // 2. Primary Ollama fails -> automatic fallback to Remote API
        $this->assertSame('Hello from Remote Fallback!', $client->chat([['role' => 'user', 'content' => 'Hi']]));
    }

    public function test_agents_respond_in_selected_language(): void
    {
        $user = User::factory()->create(['locale' => 'hi_Latn']);
        $org  = Organization::create([
            'name' => 'Lang Org',
            'slug' => 'lang-org',
            'owner_user_id' => $user->id,
        ]);

        /** @var AiOrchestratorService $orchestrator */
        $orchestrator = app(AiOrchestratorService::class);

        // Hinglish (hi_Latn)
        $hinglishContext = new CopilotContext(
            user: $user,
            organization: $org,
            currentRoute: 'dashboard',
            currentUrl: '/dashboard',
            locale: 'hi_Latn',
            sessionId: 'lang_hinglish',
            userPermissions: ['leads.view', 'tracking_links.create'],
            isSuperadmin: false,
        );
        $hinglishNav = $orchestrator->process('Take me to my campaign performance', $hinglishContext);
        $this->assertStringContainsString('Abhi aapko', $hinglishNav->message);
        $this->assertContains('Best campaign kaunsa hai', $hinglishNav->quickActions);

        // Hindi (hi - Devanagari)
        $hindiContext = new CopilotContext(
            user: $user,
            organization: $org,
            currentRoute: 'dashboard',
            currentUrl: '/dashboard',
            locale: 'hi',
            sessionId: 'lang_hindi',
            userPermissions: ['leads.view'],
            isSuperadmin: false,
        );
        $hindiNav = $orchestrator->process('Take me to my campaign performance', $hindiContext);
        $this->assertStringContainsString('अभी आपको', $hindiNav->message);

        $hindiForbidden = $orchestrator->process('Create a tracking link for Instagram', $hindiContext);
        $this->assertStringContainsString('अनुमति नहीं है', $hindiForbidden->message);

        // LLM system prompt includes Devanagari Hindi instruction for 'hi'
        $setting = PlatformLlmSetting::current();
        $setting->fill([
            'is_enabled'      => true,
            'active_provider' => PlatformLlmSetting::PROVIDER_OLLAMA,
            'ollama_enabled'  => true,
            'ollama_base_url' => 'http://127.0.0.1:11434',
            'ollama_model'    => 'llama3.2',
        ]);
        $setting->save();

        Http::fake([
            'http://127.0.0.1:11434/api/chat' => function ($request) {
                $systemMsg = $request['messages'][0]['content'] ?? '';
                $this->assertStringContainsString('Devanagari', $systemMsg);
                return Http::response(['message' => ['content' => 'लीड को पेमेंट पेंडिंग में ले जाने के लिए...']], 200);
            },
        ]);

        $hindiFaq = $orchestrator->process('How to move a lead to Payment Pending?', $hindiContext);
        $this->assertStringContainsString('लीड', $hindiFaq->message);
    }
}
