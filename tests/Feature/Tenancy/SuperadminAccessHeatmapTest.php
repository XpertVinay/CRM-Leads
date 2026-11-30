<?php

namespace Tests\Feature\Tenancy;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Tenancy\Enums\TenantRole;
use App\Modules\Tenancy\Models\UserAccessLog;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class SuperadminAccessHeatmapTest extends TestCase
{
    use RefreshDatabase;

    private function createOrg(string $name = 'Test Org', string $slug = 'test-org'): Organization
    {
        return Organization::query()->create([
            'name' => $name,
            'slug' => $slug . '-' . uniqid(),
            'currency' => 'INR',
            'status' => 'active',
        ]);
    }

    public function test_only_superadmin_can_access_heatmap_routes_and_other_roles_receive_403(): void
    {
        $org = $this->createOrg();
        $superadmin = User::factory()->create(['is_superadmin' => true]);

        // Unauthenticated
        $this->get('/superadmin/access-heatmap')->assertRedirect('/login');
        $this->getJson('/ajax/superadmin/access-heatmap')->assertUnauthorized();
        $this->get('/superadmin/access-heatmap/export')->assertRedirect('/login');

        // All non-superadmin tenant roles must be blocked with 403 and must not see the sidebar menu
        foreach (TenantRole::cases() as $role) {
            $user = User::factory()->create(['is_superadmin' => false]);
            $org->users()->attach($user->id, ['role' => $role->value]);

            $this->actingAs($user)
                ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
                ->get('/superadmin/access-heatmap')
                ->assertForbidden();

            $this->actingAs($user)
                ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
                ->getJson('/ajax/superadmin/access-heatmap')
                ->assertForbidden();

            $this->actingAs($user)
                ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
                ->get('/superadmin/access-heatmap/export')
                ->assertForbidden();
        }

        // OrgAdmin dashboard does not show Access Heatmap link
        $orgAdmin = User::factory()->create(['is_superadmin' => false]);
        $org->users()->attach($orgAdmin->id, ['role' => TenantRole::OrgAdmin->value]);
        $this->actingAs($orgAdmin)
            ->withSession(['active_organization_id' => $org->id, 'locale_selected' => true])
            ->get('/dashboard')
            ->assertOk()
            ->assertDontSee(route('superadmin.access-heatmap.index'), false);

        // Superadmin succeeds
        $this->actingAs($superadmin)
            ->get('/superadmin/access-heatmap')
            ->assertOk()
            ->assertSee('User Access Heatmap')
            ->assertSee('Access Heatmap')
            ->assertSee('tile.openstreetmap.org', false)
            ->assertSee('leaflet-heat.js', false)
            ->assertSee('sa-compact-filters', false);

        $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/access-heatmap')
            ->assertOk()
            ->assertJsonStructure([
                'kpis' => ['total_accesses', 'unique_users', 'unique_locations', 'unique_devices', 'unique_identifiers', 'failed_count'],
                'heatmap' => ['geo_hotspots', 'location_device_matrix', 'time_matrix', 'identifier_matrix'],
                'breakdowns' => ['by_device', 'by_os', 'by_browser', 'top_identifiers'],
                'listing' => ['data', 'total', 'per_page', 'current_page', 'last_page'],
            ]);
    }

    public function test_heatmap_and_listing_are_synchronized_across_all_filters(): void
    {
        $orgA = $this->createOrg('Acme Corp', 'acme-corp');
        $orgB = $this->createOrg('Nova Labs', 'nova-labs');
        $superadmin = User::factory()->create(['is_superadmin' => true]);
        $userA = User::factory()->create(['name' => 'Alice', 'email' => 'alice@acme.test', 'is_superadmin' => false]);
        $userB = User::factory()->create(['name' => 'Bob', 'email' => 'bob@nova.test', 'is_superadmin' => false]);

        UserAccessLog::query()->create([
            'user_id' => $userA->id,
            'organization_id' => $orgA->id,
            'user_name' => 'Alice',
            'user_email' => 'alice@acme.test',
            'user_role' => 'org_admin',
            'event_type' => 'login',
            'auth_method' => 'web_session',
            'status' => 'success',
            'ip_address' => '103.21.244.1',
            'country' => 'India',
            'country_code' => 'IN',
            'region' => 'Maharashtra',
            'city' => 'Mumbai',
            'latitude' => 19.0760,
            'longitude' => 72.8777,
            'device_type' => 'Desktop',
            'os' => 'macOS',
            'browser' => 'Chrome',
            'identifier_type' => 'email',
            'identifier_value' => 'alice@acme.test',
            'device_fingerprint' => 'fp_alice_mac_01',
            'accessed_at' => now()->subHours(2),
        ]);

        UserAccessLog::query()->create([
            'user_id' => $userB->id,
            'organization_id' => $orgB->id,
            'user_name' => 'Bob',
            'user_email' => 'bob@nova.test',
            'user_role' => 'sales_executive',
            'event_type' => 'login_failed',
            'auth_method' => 'web_session',
            'status' => 'failed',
            'ip_address' => '198.51.100.42',
            'country' => 'United States',
            'country_code' => 'US',
            'region' => 'California',
            'city' => 'San Francisco',
            'latitude' => 37.7749,
            'longitude' => -122.4194,
            'device_type' => 'Mobile',
            'os' => 'iOS',
            'browser' => 'Safari',
            'identifier_type' => 'device_fingerprint',
            'identifier_value' => 'fp_bob_ios_99',
            'device_fingerprint' => 'fp_bob_ios_99',
            'accessed_at' => now()->subDays(5),
        ]);

        // Filter by country=India & device_type=Desktop
        $res = $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/access-heatmap?country=India&device_type=Desktop')
            ->assertOk();

        $res->assertJsonPath('kpis.total_accesses', 1);
        $res->assertJsonPath('kpis.failed_count', 0);
        $res->assertJsonCount(1, 'heatmap.geo_hotspots');
        $res->assertJsonPath('heatmap.geo_hotspots.0.city', 'Mumbai');
        $res->assertJsonCount(1, 'listing.data');
        $res->assertJsonPath('listing.data.0.user_email', 'alice@acme.test');

        // Filter by identifier_type=device_fingerprint & status=failed
        $resFailed = $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/access-heatmap?identifier_type=device_fingerprint&status=failed')
            ->assertOk();

        $resFailed->assertJsonPath('kpis.total_accesses', 1);
        $resFailed->assertJsonPath('kpis.failed_count', 1);
        $resFailed->assertJsonPath('heatmap.geo_hotspots.0.country', 'United States');
        $resFailed->assertJsonPath('listing.data.0.identifier_value', 'fp_bob_ios_99');

        // Filter by organization_id
        $resOrgB = $this->actingAs($superadmin)
            ->getJson('/ajax/superadmin/access-heatmap?organization_id=' . $orgB->id)
            ->assertOk();
        $resOrgB->assertJsonPath('kpis.total_accesses', 1);
        $resOrgB->assertJsonPath('listing.data.0.organization_name', 'Nova Labs');

        // CSV Export respects filters
        $csvRes = $this->actingAs($superadmin)
            ->get('/superadmin/access-heatmap/export?country=India')
            ->assertOk();
        $this->assertStringContainsString('text/csv', (string) $csvRes->headers->get('Content-Type'));
        $csvContent = $csvRes->streamedContent();
        $this->assertStringContainsString('alice@acme.test', $csvContent);
        $this->assertStringNotContainsString('bob@nova.test', $csvContent);
    }

    public function test_login_and_failed_login_automatically_record_access_telemetry(): void
    {
        $org = $this->createOrg('Telemetry Org', 'telemetry-org');
        $user = User::factory()->create([
            'email' => 'telemetry@crm.local',
            'password' => Hash::make('Secret@12345'),
            'is_superadmin' => false,
        ]);
        $org->users()->attach($user->id, ['role' => TenantRole::OrgAdmin->value]);

        // Failed login
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) AppleWebKit/605.1.15 Mobile/15E148 Safari/604.1',
            'CF-IPCountry' => 'IN',
            'X-City' => 'Bengaluru',
        ])->post('/login', [
            'email' => 'telemetry@crm.local',
            'password' => 'WrongPassword!',
        ]);

        $failedLog = UserAccessLog::query()->where('event_type', 'login_failed')->latest('id')->first();
        $this->assertNotNull($failedLog);
        $this->assertSame('failed', $failedLog->status);
        $this->assertSame('Mobile', $failedLog->device_type);
        $this->assertSame('iOS', $failedLog->os);
        $this->assertSame('IN', $failedLog->country_code);
        $this->assertSame('Bengaluru', $failedLog->city);
        $this->assertSame('telemetry@crm.local', $failedLog->identifier_value);

        // Successful login
        $this->withHeaders([
            'User-Agent' => 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 Chrome/120.0.0.0 Safari/537.36',
            'CF-IPCountry' => 'US',
            'X-City' => 'New York',
        ])->post('/login', [
            'email' => 'telemetry@crm.local',
            'password' => 'Secret@12345',
        ])->assertRedirect('/dashboard');

        $successLog = UserAccessLog::query()->where('event_type', 'login')->latest('id')->first();
        $this->assertNotNull($successLog);
        $this->assertSame('success', $successLog->status);
        $this->assertSame($user->id, $successLog->user_id);
        $this->assertSame('Desktop', $successLog->device_type);
        $this->assertSame('macOS', $successLog->os);
        $this->assertSame('Chrome', $successLog->browser);
        $this->assertSame('US', $successLog->country_code);
        $this->assertSame('New York', $successLog->city);
        $this->assertNotEmpty($successLog->device_fingerprint);
    }

    public function test_public_ip_without_geo_headers_resolves_location_instead_of_unknown_xx(): void
    {
        Http::fake([
            'https://ipwho.is/49.36.120.15' => Http::response([
                'success' => true,
                'country' => 'India',
                'country_code' => 'IN',
                'region' => 'Karnataka',
                'city' => 'Bengaluru',
                'latitude' => 12.9716,
                'longitude' => 77.5946,
                'timezone' => ['id' => 'Asia/Kolkata'],
            ], 200),
        ]);

        $org = $this->createOrg('Geo Org', 'geo-org');
        $user = User::factory()->create([
            'email' => 'geo@crm.local',
            'password' => Hash::make('Secret@12345'),
            'is_superadmin' => false,
        ]);
        $org->users()->attach($user->id, ['role' => TenantRole::OrgAdmin->value]);

        $this->withHeaders([
            'X-Forwarded-For' => '49.36.120.15',
            'CF-IPCountry' => 'XX',
        ])->post('/login', [
            'email' => 'geo@crm.local',
            'password' => 'Secret@12345',
        ])->assertRedirect('/dashboard');

        $log = UserAccessLog::query()->where('user_id', $user->id)->latest('id')->first();
        $this->assertNotNull($log);
        $this->assertSame('49.36.120.15', $log->ip_address);
        $this->assertSame('IN', $log->country_code);
        $this->assertSame('India', $log->country);
        $this->assertSame('Karnataka', $log->region);
        $this->assertSame('Bengaluru', $log->city);
        $this->assertEqualsWithDelta(12.9716, (float) $log->latitude, 0.001);
        $this->assertEqualsWithDelta(77.5946, (float) $log->longitude, 0.001);
        $this->assertSame('Asia/Kolkata', $log->timezone);
    }

    public function test_resolve_access_locations_command_backfills_unknown_xx_rows(): void
    {
        Http::fake([
            'https://ipwho.is/8.8.8.8' => Http::response(['success' => false], 500),
            'http://ip-api.com/json/8.8.8.8*' => Http::response([
                'status' => 'success',
                'country' => 'United States',
                'countryCode' => 'US',
                'regionName' => 'Virginia',
                'city' => 'Ashburn',
                'lat' => 39.03,
                'lon' => -77.5,
                'timezone' => 'America/New_York',
            ], 200),
        ]);

        $log = UserAccessLog::query()->create([
            'user_name' => 'Backfill User',
            'user_email' => 'backfill@crm.local',
            'event_type' => 'login',
            'auth_method' => 'web_session',
            'status' => 'success',
            'ip_address' => '8.8.8.8',
            'country' => 'Unknown',
            'country_code' => 'XX',
            'city' => 'Unknown',
            'latitude' => 20.5937,
            'longitude' => 78.9629,
            'device_type' => 'Desktop',
            'os' => 'Linux',
            'browser' => 'Chrome',
            'identifier_type' => 'email',
            'identifier_value' => 'backfill@crm.local',
            'accessed_at' => now(),
        ]);

        $this->artisan('crm:resolve-access-locations')
            ->assertExitCode(0);

        $log->refresh();
        $this->assertSame('US', $log->country_code);
        $this->assertSame('United States', $log->country);
        $this->assertSame('Virginia', $log->region);
        $this->assertSame('Ashburn', $log->city);
        $this->assertEqualsWithDelta(39.03, (float) $log->latitude, 0.001);
        $this->assertEqualsWithDelta(-77.5, (float) $log->longitude, 0.001);
    }
}
