<?php

namespace Tests\Feature\Security;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Leads\Models\Lead;
use App\Modules\Pipeline\Models\Account;
use App\Modules\Pipeline\Models\Contact;
use App\Modules\Pipeline\Models\Deal;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Support\Security\DataEncrypter;
use Database\Seeders\MillionScaleVerificationSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class MillionScaleIsolationAndPerformanceTest extends TestCase
{
    use RefreshDatabase;

    public function test_million_scale_seeder_enforces_encryption_isolation_and_bounded_queries(): void
    {
        $seeder = app(MillionScaleVerificationSeeder::class);
        $seeder->configure(scale: 0.002, chunkSize: 500, wipeExistingScale: false);
        $seeder->run();

        $alpha = Organization::query()->where('slug', 'scale-alpha')->firstOrFail();
        $beta = Organization::query()->where('slug', 'scale-beta')->firstOrFail();

        $alphaSpec = MillionScaleVerificationSeeder::TENANT_SPECS['alpha'];
        $betaSpec = MillionScaleVerificationSeeder::TENANT_SPECS['beta'];

        $alphaAdmin = User::query()->whereBlindIndex('email_hash', $alphaSpec['admin_email'], 'email')->firstOrFail();
        $alphaViewer = User::query()->whereBlindIndex('email_hash', $alphaSpec['viewer_email'], 'email')->firstOrFail();

        // 1. Encryption at rest & blind index verification
        $rawLead = DB::table('leads')->where('organization_id', $alpha->id)->first();
        $this->assertNotNull($rawLead);
        $encrypter = DataEncrypter::instance();
        $this->assertTrue($encrypter->isEncryptedPayload((string) $rawLead->first_name));
        $this->assertTrue($encrypter->isEncryptedPayload((string) $rawLead->email));
        $this->assertSame(64, strlen((string) $rawLead->email_hash));

        // 2. Cross-tenant search isolation (Alpha searching for Beta's canary email & phone)
        $this->actingAs($alphaAdmin)
            ->withSession(['active_organization_id' => $alpha->id]);

        $this->get('/leads?search='.urlencode($betaSpec['canary_email']))
            ->assertOk()
            ->assertDontSee($betaSpec['canary_email'])
            ->assertDontSee('Beta Canary');

        $this->getJson('/ajax/search?q='.urlencode($betaSpec['canary_email']))
            ->assertOk()
            ->assertDontSee($betaSpec['canary_email'])
            ->assertDontSee($betaSpec['canary_account']);

        // Alpha can find its own canary lead via global search blind index
        $this->getJson('/ajax/search?q='.urlencode($alphaSpec['canary_email']))
            ->assertOk()
            ->assertSee('Alpha Canary');

        // 3. Cross-tenant IDOR protection
        $betaLeadId = Lead::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $beta->id)
            ->value('id');
        $betaContactId = Contact::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $beta->id)
            ->value('id');
        $betaAccountId = Account::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $beta->id)
            ->value('id');
        $betaDealId = Deal::withoutGlobalScope(OrganizationScope::class)
            ->where('organization_id', $beta->id)
            ->value('id');

        $this->get("/leads/{$betaLeadId}")->assertNotFound();
        $this->get("/contacts/{$betaContactId}")->assertNotFound();
        $this->get("/accounts/{$betaAccountId}")->assertNotFound();
        $this->get("/deals/{$betaDealId}")->assertNotFound();

        // 4. Unauthorized org switch
        $this->postJson('/ajax/organizations/switch', ['organization_id' => $beta->id])
            ->assertStatus(403);

        // 5. Bounded query count (no N+1 explosion on listings)
        DB::flushQueryLog();
        DB::enableQueryLog();
        $this->get('/leads')->assertOk();
        $leadQueries = count(DB::getQueryLog());
        DB::disableQueryLog();
        $this->assertLessThan(60, $leadQueries, "Expected < 60 queries on /leads, got {$leadQueries}");

        // 6. RBAC ReadOnly viewer cannot create leads
        app(TenantContext::class)->clear();
        $this->actingAs($alphaViewer)
            ->withSession(['active_organization_id' => $alpha->id])
            ->postJson('/ajax/leads', [
                'first_name' => 'Blocked',
                'email' => 'blocked@scale.test',
                'type' => 'B2C',
            ])
            ->assertStatus(403);
    }
}
