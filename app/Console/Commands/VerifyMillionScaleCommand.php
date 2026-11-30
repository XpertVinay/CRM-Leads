<?php

namespace App\Console\Commands;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Tenancy\Context\TenantContext;
use App\Modules\Tenancy\Scopes\OrganizationScope;
use App\Support\Security\DataEncrypter;
use Database\Seeders\MillionScaleVerificationSeeder;
use Illuminate\Console\Command;
use Illuminate\Contracts\Http\Kernel as HttpKernel;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class VerifyMillionScaleCommand extends Command
{
    protected $signature = 'crm:verify-scale
                            {--threshold-ms=500 : Warn if any endpoint/query exceeds this latency in ms}';

    protected $description = 'Verify portal performance (latency, query counts, EXPLAIN plans) and multi-tenant isolation on the million-row dataset';

    private int $failures = 0;

    public function handle(HttpKernel $kernel): int
    {
        $thresholdMs = (float) $this->option('threshold-ms');

        $this->info('=== 1. Database Scale Summary ===');
        $tables = [
            'organizations', 'users', 'accounts', 'contacts', 'deals',
            'leads', 'link_clicks', 'touchpoints', 'activities',
            'follow_ups', 'audit_logs', 'user_access_logs',
        ];

        $totalRows = 0;
        $rowsSummary = [];
        foreach ($tables as $t) {
            $count = DB::table($t)->count();
            $totalRows += $count;
            $rowsSummary[] = [$t, number_format($count)];
        }
        $this->table(['Table', 'Row Count'], $rowsSummary);
        $this->info('Total rows across core tables: '.number_format($totalRows));

        $alpha = Organization::query()->where('slug', 'scale-alpha')->first();
        $beta = Organization::query()->where('slug', 'scale-beta')->first();
        if (! $alpha || ! $beta) {
            $this->error('Scale organizations not found. Run `php artisan crm:seed-scale` first.');

            return self::FAILURE;
        }

        $alphaAdmin = User::query()->whereBlindIndex('email_hash', MillionScaleVerificationSeeder::TENANT_SPECS['alpha']['admin_email'], 'email')->firstOrFail();
        $alphaViewer = User::query()->whereBlindIndex('email_hash', MillionScaleVerificationSeeder::TENANT_SPECS['alpha']['viewer_email'], 'email')->firstOrFail();
        $superadmin = User::query()->where('is_superadmin', true)->first();

        $this->newLine();
        $this->info('=== 2. Index & EXPLAIN Plan Verification ===');
        $this->checkExplainPlans($alpha->id, DataEncrypter::instance());

        $this->newLine();
        $this->info('=== 3. Portal HTTP Endpoint Performance Benchmarks ===');
        $this->benchmarkEndpoints($kernel, $alpha, $alphaAdmin, $superadmin, $thresholdMs);

        $this->newLine();
        $this->info('=== 4. Multi-Tenant Isolation & Security Verification ===');
        $this->verifyIsolation($kernel, $alpha, $beta, $alphaAdmin, $alphaViewer);

        $this->newLine();
        $this->info('=== 5. Encryption-at-Rest Verification ===');
        $this->verifyEncryptionAtRest($alpha->id);

        $this->newLine();
        if ($this->failures > 0) {
            $this->error("Verification completed with {$this->failures} failure(s).");

            return self::FAILURE;
        }

        $this->info('All performance, index, isolation, and encryption checks PASSED.');

        return self::SUCCESS;
    }

    private function checkExplainPlans(int $alphaOrgId, DataEncrypter $encrypter): void
    {
        $canaryHash = $encrypter->blindIndex(MillionScaleVerificationSeeder::TENANT_SPECS['alpha']['canary_email'], 'email');

        $queries = [
            'Leads paginated by org + created_at' => [
                'sql' => 'EXPLAIN SELECT id, lead_reference, status, created_at FROM leads WHERE organization_id = ? AND deleted_at IS NULL ORDER BY created_at DESC LIMIT 25',
                'bindings' => [$alphaOrgId],
            ],
            'Leads blind-index email_hash lookup' => [
                'sql' => 'EXPLAIN SELECT id, lead_reference FROM leads WHERE organization_id = ? AND email_hash = ? AND deleted_at IS NULL LIMIT 25',
                'bindings' => [$alphaOrgId, $canaryHash],
            ],
            'Deals by org + pipeline + stage' => [
                'sql' => 'EXPLAIN SELECT id, title, amount FROM deals WHERE organization_id = ? AND deleted_at IS NULL LIMIT 25',
                'bindings' => [$alphaOrgId],
            ],
            'FollowUps by org + status + due_at' => [
                'sql' => 'EXPLAIN SELECT id, lead_id, due_at FROM follow_ups WHERE organization_id = ? AND status = ? ORDER BY due_at ASC LIMIT 25',
                'bindings' => [$alphaOrgId, 'pending'],
            ],
        ];

        $results = [];
        foreach ($queries as $label => $q) {
            $start = microtime(true);
            $explain = DB::select($q['sql'], $q['bindings']);
            $actualSql = str_replace('EXPLAIN ', '', $q['sql']);
            DB::select($actualSql, $q['bindings']);
            $ms = round((microtime(true) - $start) * 1000, 2);

            $row = $explain[0] ?? null;
            $type = $row->type ?? 'N/A';
            $key = $row->key ?? 'NONE';
            $rowsEst = $row->rows ?? 0;

            if ($type === 'ALL') {
                $this->failures++;
                $status = 'FAIL (FULL SCAN)';
            } else {
                $status = 'PASS';
            }

            $results[] = [$label, $type, $key ?: 'NONE', number_format((int) $rowsEst), "{$ms} ms", $status];
        }

        $this->table(['Query', 'Access Type', 'Index Used', 'Est. Rows', 'Exec Time', 'Status'], $results);
    }

    private function benchmarkEndpoints(HttpKernel $kernel, Organization $alpha, User $alphaAdmin, ?User $superadmin, float $thresholdMs): void
    {
        $canaryEmail = MillionScaleVerificationSeeder::TENANT_SPECS['alpha']['canary_email'];

        $routes = [
            ['label' => 'GET /dashboard', 'uri' => '/dashboard', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /leads (page 1)', 'uri' => '/leads', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /leads?search=canary', 'uri' => '/leads?search='.urlencode($canaryEmail), 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /contacts', 'uri' => '/contacts', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /accounts', 'uri' => '/accounts', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /deals', 'uri' => '/deals', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /follow-ups', 'uri' => '/follow-ups', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /campaigns', 'uri' => '/campaigns', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /analytics/executive', 'uri' => '/analytics/executive', 'user' => $alphaAdmin, 'org' => $alpha],
            ['label' => 'GET /ajax/search?q=canary', 'uri' => '/ajax/search?q='.urlencode($canaryEmail), 'user' => $alphaAdmin, 'org' => $alpha, 'json' => true],
        ];

        if ($superadmin) {
            $routes[] = ['label' => 'GET /superadmin/access-heatmap', 'uri' => '/superadmin/access-heatmap', 'user' => $superadmin, 'org' => null];
        }

        $tableRows = [];
        foreach ($routes as $r) {
            $res = $this->dispatchAs(
                $kernel,
                'GET',
                $r['uri'],
                $r['user'],
                $r['org'],
                [],
                (bool) ($r['json'] ?? false)
            );

            $status = $res['status'];
            $ms = $res['ms'];
            $queries = $res['queries'];
            $note = $status >= 200 && $status < 300
                ? ($ms > $thresholdMs ? "SLOW (>{$thresholdMs}ms)" : 'OK')
                : "HTTP {$status}";

            if ($status >= 500) {
                $this->failures++;
            }

            $tableRows[] = [$r['label'], $status, "{$ms} ms", $queries, $note];
        }

        $this->table(['Endpoint', 'HTTP', 'Latency', 'SQL Queries', 'Status'], $tableRows);
    }

    private function verifyIsolation(HttpKernel $kernel, Organization $alpha, Organization $beta, User $alphaAdmin, User $alphaViewer): void
    {
        $betaSpec = MillionScaleVerificationSeeder::TENANT_SPECS['beta'];
        $betaLead = DB::table('leads')->where('organization_id', $beta->id)->first();
        $betaContact = DB::table('contacts')->where('organization_id', $beta->id)->first();
        $betaAccount = DB::table('accounts')->where('organization_id', $beta->id)->first();
        $betaDeal = DB::table('deals')->where('organization_id', $beta->id)->first();

        $checks = [];

        // 1. Cross-tenant search for Beta's canary email from Alpha
        $searchRes = $this->dispatchAs($kernel, 'GET', '/ajax/search?q='.urlencode($betaSpec['canary_email']), $alphaAdmin, $alpha, [], true);
        $body = $searchRes['body'];
        $leaked = str_contains($body, $betaSpec['canary_email']) || str_contains($body, $betaSpec['canary_account']);
        $checks[] = $this->recordCheck('Cross-tenant global search (Beta email from Alpha)', ! $leaked, 'HTTP '.$searchRes['status']);

        // 2. Cross-tenant leads listing search for Beta's canary phone
        $leadSearchRes = $this->dispatchAs($kernel, 'GET', '/leads?search='.urlencode($betaSpec['canary_phone']), $alphaAdmin, $alpha);
        $leakedLead = str_contains($leadSearchRes['body'], $betaSpec['canary_email']) || str_contains($leadSearchRes['body'], 'Beta Canary');
        $checks[] = $this->recordCheck('Cross-tenant leads search (Beta phone from Alpha)', ! $leakedLead, 'HTTP '.$leadSearchRes['status']);

        // 3. Cross-tenant IDOR on Lead show/update/delete
        if ($betaLead) {
            $idorLead = $this->dispatchAs($kernel, 'GET', "/leads/{$betaLead->id}", $alphaAdmin, $alpha);
            $checks[] = $this->recordCheck("IDOR GET /leads/{$betaLead->id} (Beta lead from Alpha)", in_array($idorLead['status'], [403, 404], true), 'HTTP '.$idorLead['status']);
        }

        // 4. Cross-tenant IDOR on Contact
        if ($betaContact) {
            $idorContact = $this->dispatchAs($kernel, 'GET', "/contacts/{$betaContact->id}", $alphaAdmin, $alpha);
            $checks[] = $this->recordCheck("IDOR GET /contacts/{$betaContact->id} (Beta contact from Alpha)", in_array($idorContact['status'], [403, 404], true), 'HTTP '.$idorContact['status']);
        }

        // 5. Cross-tenant IDOR on Account
        if ($betaAccount) {
            $idorAccount = $this->dispatchAs($kernel, 'GET', "/accounts/{$betaAccount->id}", $alphaAdmin, $alpha);
            $checks[] = $this->recordCheck("IDOR GET /accounts/{$betaAccount->id} (Beta account from Alpha)", in_array($idorAccount['status'], [403, 404], true), 'HTTP '.$idorAccount['status']);
        }

        // 6. Cross-tenant IDOR on Deal
        if ($betaDeal) {
            $idorDeal = $this->dispatchAs($kernel, 'GET', "/deals/{$betaDeal->id}", $alphaAdmin, $alpha);
            $checks[] = $this->recordCheck("IDOR GET /deals/{$betaDeal->id} (Beta deal from Alpha)", in_array($idorDeal['status'], [403, 404], true), 'HTTP '.$idorDeal['status']);
        }

        // 7. Org switch to non-member Beta org
        $switchRes = $this->dispatchAs($kernel, 'POST', '/ajax/organizations/switch', $alphaAdmin, $alpha, ['organization_id' => $beta->id], true);
        $checks[] = $this->recordCheck('Unauthorized org switch (Alpha -> Beta)', $switchRes['status'] === 403, 'HTTP '.$switchRes['status']);

        // 8. RBAC ReadOnly viewer cannot create lead
        $rbacRes = $this->dispatchAs($kernel, 'POST', '/ajax/leads', $alphaViewer, $alpha, [
            'first_name' => 'Unauthorized',
            'email' => 'unauth@test.local',
            'type' => 'B2C',
        ], true);
        $checks[] = $this->recordCheck('RBAC ReadOnly viewer blocked from POST /ajax/leads', $rbacRes['status'] === 403, 'HTTP '.$rbacRes['status']);

        // 9. API Token isolation (/api/me)
        $apiReq = Request::create('/api/me', 'GET', [], [], [], [
            'HTTP_AUTHORIZATION' => 'Bearer '.MillionScaleVerificationSeeder::TENANT_SPECS['alpha']['api_token'],
            'HTTP_ACCEPT' => 'application/json',
        ]);
        $apiResp = $kernel->handle($apiReq);
        $apiJson = json_decode((string) $apiResp->getContent(), true);
        $apiOk = $apiResp->getStatusCode() === 200 && (($apiJson['organization']['slug'] ?? null) === 'scale-alpha');
        $checks[] = $this->recordCheck('API token scoped strictly to scale-alpha', $apiOk, 'org='.($apiJson['organization']['slug'] ?? 'none'));

        $this->table(['Security / Isolation Check', 'Result', 'Detail'], $checks);
    }

    private function verifyEncryptionAtRest(int $alphaOrgId): void
    {
        $rawLead = DB::table('leads')->where('organization_id', $alphaOrgId)->first();
        $encrypter = DataEncrypter::instance();

        $checks = [];
        $isCipher = $rawLead && $encrypter->isEncryptedPayload((string) $rawLead->first_name)
            && $encrypter->isEncryptedPayload((string) $rawLead->email)
            && $encrypter->isEncryptedPayload((string) $rawLead->phone);
        $checks[] = $this->recordCheck('Leads PII columns encrypted at rest (AES-256-CBC)', (bool) $isCipher, $isCipher ? 'Valid ciphertext' : 'Plaintext detected!');

        $hashOk = $rawLead && strlen((string) $rawLead->email_hash) === 64 && strlen((string) $rawLead->phone_hash) === 64;
        $checks[] = $this->recordCheck('Leads blind-index hashes are 64-char HMAC-SHA256', (bool) $hashOk, $hashOk ? '64-char hex' : 'Invalid hash');

        $decrypted = $rawLead ? $encrypter->decryptString($rawLead->email) : null;
        $decryptOk = is_string($decrypted) && str_contains($decrypted, '@');
        $checks[] = $this->recordCheck('Ciphertext decrypts cleanly via DataEncrypter', $decryptOk, $decryptOk ? 'Decrypted OK' : 'Decrypt failed');

        $this->table(['Encryption Check', 'Result', 'Detail'], $checks);
    }

    /**
     * @return array{status: int, ms: float, queries: int, body: string}
     */
    private function dispatchAs(HttpKernel $kernel, string $method, string $uri, User $user, ?Organization $org, array $params = [], bool $json = false): array
    {
        app(TenantContext::class)->clear();
        Auth::guard('web')->login($user);

        $server = ['REMOTE_ADDR' => '127.0.0.1'];
        if ($json) {
            $server['HTTP_ACCEPT'] = 'application/json';
            $server['HTTP_X_REQUESTED_WITH'] = 'XMLHttpRequest';
        }
        if ($org) {
            $server['HTTP_X_ORGANIZATION_ID'] = (string) $org->id;
        }

        $session = app('session.store');
        $session->start();
        if ($org) {
            $session->put('active_organization_id', $org->id);
        } else {
            $session->forget('active_organization_id');
        }
        $server['HTTP_X_CSRF_TOKEN'] = $session->token();
        $request = Request::create($uri, $method, $params, [], [], $server);
        $request->setLaravelSession($session);
        $request->setUserResolver(fn () => $user);

        DB::flushQueryLog();
        DB::enableQueryLog();
        $start = microtime(true);

        $response = $kernel->handle($request);

        $ms = round((microtime(true) - $start) * 1000, 2);
        $queryCount = count(DB::getQueryLog());
        DB::disableQueryLog();
        app(TenantContext::class)->clear();

        return [
            'status' => $response->getStatusCode(),
            'ms' => $ms,
            'queries' => $queryCount,
            'body' => (string) $response->getContent(),
        ];
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function recordCheck(string $label, bool $passed, string $detail): array
    {
        if (! $passed) {
            $this->failures++;
        }

        return [$label, $passed ? 'PASS' : 'FAIL', $detail];
    }
}
