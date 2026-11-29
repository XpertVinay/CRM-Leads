<?php

declare(strict_types=1);

namespace Tests\Feature\Localization;

use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tracking\Models\TrackingLink;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class FormValidatorIntegrationTest extends TestCase
{
    use RefreshDatabase;
    use WithTenancyHelpers;

    public function test_jquery_validator_static_assets_exist_and_are_precached(): void
    {
        $pluginPath = public_path('assets/js/jquery.validate.min.js');
        $initPath = public_path('assets/js/crm-validator.js');
        $swPath = public_path('sw.js');

        $this->assertFileExists($pluginPath);
        $this->assertFileExists($initPath);
        $this->assertGreaterThan(0, File::size($pluginPath));
        $this->assertGreaterThan(0, File::size($initPath));

        $sw = File::get($swPath);
        $this->assertStringContainsString('/assets/js/jquery.validate.min.js', $sw);
        $this->assertStringContainsString('/assets/js/crm-validator.js', $sw);

        foreach (File::allFiles(resource_path('views')) as $viewFile) {
            $this->assertStringNotContainsString(
                'reportValidity()',
                File::get($viewFile->getPathname()),
                "Unexpected native reportValidity() found in {$viewFile->getRelativePathname()}"
            );
        }
    }

    public function test_auth_crm_and_capture_pages_load_jquery_validator_and_localized_messages(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('assets/js/jquery.validate.min.js', false)
            ->assertSee('assets/js/crm-validator.js', false)
            ->assertSee('window.CRM_I18N', false)
            ->assertSee('Please enter :field.', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('assets/js/jquery.validate.min.js', false)
            ->assertSee('assets/js/crm-validator.js', false)
            ->assertSee('minlength="8"', false);

        ['organization' => $org, 'user' => $admin] = $this->createOrgWithUser(TenantRole::OrgAdmin->value);
        $this->actingAsOrgMember($admin, $org);

        foreach (['/dashboard', '/leads', '/contacts', '/deals', '/settings/team'] as $route) {
            $this->get($route)
                ->assertOk()
                ->assertSee('assets/js/jquery.validate.min.js', false)
                ->assertSee('assets/js/crm-validator.js', false)
                ->assertSee('window.CRM_I18N', false);
        }

        $link = TrackingLink::create([
            'organization_id' => $org->id,
            'code' => 'val-link',
            'slug' => 'val-link',
            'name' => 'Validator Link',
            'destination_url' => 'https://example.test/whatsapp',
            'channel' => 'ad',
            'is_active' => true,
        ]);

        $hiResp = $this->get('/go/' . $link->slug . '?lang=hi')
            ->assertOk()
            ->assertSee('assets/js/jquery.min.js', false)
            ->assertSee('assets/js/jquery.validate.min.js', false)
            ->assertSee('assets/js/crm-validator.js', false)
            ->assertSee('window.CRM_I18N', false);

        $this->assertStringContainsString(
            trim((string) json_encode('कृपया :field दर्ज करें।'), '"'),
            (string) $hiResp->getContent()
        );

        $this->get('/go/' . $link->slug . '?lang=hi_Latn')
            ->assertOk()
            ->assertSee('Kripya :field darj karein.', false);
    }
}
