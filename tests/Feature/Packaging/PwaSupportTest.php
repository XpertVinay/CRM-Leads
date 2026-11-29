<?php

declare(strict_types=1);

namespace Tests\Feature\Packaging;

use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\TrackingLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class PwaSupportTest extends TestCase
{
    use RefreshDatabase;
    use WithTenancyHelpers;

    public function test_manifest_and_pwa_icons_exist_and_are_valid(): void
    {
        $manifestPath = public_path('manifest.webmanifest');
        $this->assertFileExists($manifestPath);

        $manifest = json_decode(File::get($manifestPath), true, 512, JSON_THROW_ON_ERROR);
        $this->assertSame('standalone', $manifest['display'] ?? null);
        $this->assertSame('/', $manifest['scope'] ?? null);
        $this->assertNotEmpty($manifest['name'] ?? null);
        $this->assertNotEmpty($manifest['short_name'] ?? null);
        $this->assertNotEmpty($manifest['start_url'] ?? null);
        $this->assertSame('#3525cd', $manifest['theme_color'] ?? null);
        $this->assertSame('#f8f9ff', $manifest['background_color'] ?? null);

        $icons = $manifest['icons'] ?? [];
        $this->assertGreaterThanOrEqual(4, count($icons));

        foreach ($icons as $icon) {
            $relative = ltrim((string) ($icon['src'] ?? ''), '/');
            $fullPath = public_path($relative);
            $this->assertFileExists($fullPath, "Missing PWA icon: {$relative}");

            $imageInfo = @getimagesize($fullPath);
            $this->assertIsArray($imageInfo, "Icon {$relative} must be a valid image.");
            $this->assertSame(IMAGETYPE_PNG, $imageInfo[2], "Icon {$relative} must be PNG.");
        }

        $this->assertFileExists(public_path('icons/apple-touch-icon.png'));
        $this->assertFileExists(public_path('icons/icon.svg'));
    }

    public function test_service_worker_offline_page_and_pwa_script_exist_with_multi_tenant_bypasses(): void
    {
        $swPath = public_path('sw.js');
        $offlinePath = public_path('offline.html');
        $pwaJsPath = public_path('assets/js/pwa.js');
        $htaccessPath = public_path('.htaccess');

        $this->assertFileExists($swPath);
        $this->assertFileExists($offlinePath);
        $this->assertFileExists($pwaJsPath);
        $this->assertFileExists($htaccessPath);

        $sw = File::get($swPath);
        foreach (['/ajax/', '/api/', '/livewire/', '/login', '/register', '/logout', '/go/', '/l/'] as $excludedPrefix) {
            $this->assertStringContainsString(
                $excludedPrefix,
                $sw,
                "Service worker must explicitly bypass tenant/auth route {$excludedPrefix}."
            );
        }

        $this->assertStringContainsString('/offline.html', $sw);
        $this->assertStringContainsString('SKIP_WAITING', $sw);
        $this->assertStringContainsString("request.mode === 'navigate'", $sw);

        $pwaJs = File::get($pwaJsPath);
        $this->assertStringContainsString('data-pwa-install-btn', $pwaJs);
        $this->assertStringContainsString('beforeinstallprompt', $pwaJs);
        $this->assertStringContainsString('appinstalled', $pwaJs);
        $this->assertStringContainsString('maxTouchPoints', $pwaJs);
        $this->assertStringContainsString('CriOS', $pwaJs);
        $this->assertStringContainsString('crm-pwa-ios-modal', $pwaJs);

        $htaccess = File::get($htaccessPath);
        $this->assertStringContainsString('application/manifest+json .webmanifest', $htaccess);
        $this->assertStringContainsString('Service-Worker-Allowed', $htaccess);
    }

    public function test_public_and_authenticated_pages_render_pwa_tags_without_vite(): void
    {
        foreach (['/', '/login', '/register', route('guide.workflow'), route('guide.faq'), route('legal.verification'), route('legal.privacy'), route('legal.terms'), route('legal.billing')] as $route) {
            $response = $this->get($route);
            $response->assertOk()
                ->assertDontSee('@vite', false)
                ->assertDontSee('/build/assets/', false)
                ->assertSee('manifest.webmanifest', false)
                ->assertSee('name="theme-color" content="#3525cd"', false)
                ->assertSee('icons/apple-touch-icon.png', false)
                ->assertSee('assets/js/pwa.js', false)
                ->assertSee('crm-pwa-install-btn', false)
                ->assertSee('data-pwa-install-btn', false)
                ->assertSee('crm-pwa-install-banner', false)
                ->assertSee('crm-pwa-ios-modal', false);
        }

        $this->get('/')
            ->assertOk()
            ->assertSee('crm-pwa-hero-install-btn', false);

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->actingAsOrgMember($admin, $org);

        $this->get('/dashboard')
            ->assertOk()
            ->assertDontSee('@vite', false)
            ->assertSee('manifest.webmanifest', false)
            ->assertSee('assets/js/pwa.js', false)
            ->assertSee('crm-pwa-install-btn', false)
            ->assertSee('data-pwa-install-btn', false)
            ->assertSee('crm-pwa-offline-bar', false);
    }

    public function test_public_lead_capture_and_unavailable_pages_do_not_prompt_crm_install(): void
    {
        ['organization' => $org] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);

        $activeLink = TrackingLink::create([
            'organization_id' => $org->id,
            'code' => 'pwa-active',
            'slug' => 'pwa-active',
            'name' => 'PWA Active Link',
            'destination_url' => 'https://example.test/whatsapp',
            'channel' => 'ad',
            'is_active' => true,
        ]);

        $inactiveLink = TrackingLink::create([
            'organization_id' => $org->id,
            'code' => 'pwa-inactive',
            'slug' => 'pwa-inactive',
            'name' => 'PWA Inactive Link',
            'destination_url' => 'https://example.test/whatsapp',
            'channel' => 'ad',
            'is_active' => false,
        ]);

        $this->get('/go/' . $activeLink->slug)
            ->assertOk()
            ->assertSee('name="theme-color" content="#3525cd"', false)
            ->assertSee('icons/apple-touch-icon.png', false)
            ->assertDontSee('crm-pwa-install-btn', false)
            ->assertDontSee('data-pwa-install-btn', false)
            ->assertDontSee('crm-pwa-install-banner', false)
            ->assertDontSee('crm-pwa-ios-modal', false)
            ->assertDontSee('assets/js/pwa.js', false);

        $this->get('/go/' . $inactiveLink->slug)
            ->assertStatus(410)
            ->assertSee('name="theme-color" content="#3525cd"', false)
            ->assertDontSee('crm-pwa-install-btn', false)
            ->assertDontSee('data-pwa-install-btn', false)
            ->assertDontSee('crm-pwa-install-banner', false)
            ->assertDontSee('crm-pwa-ios-modal', false)
            ->assertDontSee('assets/js/pwa.js', false);
    }

    public function test_translation_files_remain_valid_json_with_pwa_keys(): void
    {
        foreach (['en_IN.json', 'hi.json', 'hi_Latn.json'] as $file) {
            $decoded = json_decode(File::get(lang_path($file)), true, 512, JSON_THROW_ON_ERROR);
            $this->assertArrayHasKey('Install App', $decoded);
            $this->assertArrayHasKey('Refresh', $decoded);
            $this->assertArrayHasKey('You are currently offline. Live CRM actions require an internet connection.', $decoded);
            $this->assertArrayHasKey('Tap Share then "Add to Home Screen" for quick app access.', $decoded);
            $this->assertArrayHasKey('Tap the Share icon and choose "Add to Home Screen" to install.', $decoded);
        }
    }
}
