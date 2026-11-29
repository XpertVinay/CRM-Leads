<?php

namespace Tests\Feature;

use App\Models\Organization;
use App\Modules\Tracking\Models\TrackingLink;
use App\Support\LocaleHelper;
use Database\Seeders\SubscriptionPlanSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoAndGeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_landing_page_includes_seo_meta_canonical_hreflang_and_json_ld(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $response = $this->get('/');

        $response->assertOk()
            ->assertSee('<meta name="robots" content="index, follow">', false)
            ->assertSee('<link rel="canonical"', false)
            ->assertSee('<link rel="image_src"', false)
            ->assertSee('rel="alternate" hreflang="en-IN"', false)
            ->assertSee('rel="alternate" hreflang="hi-IN"', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('property="og:description"', false)
            ->assertSee('property="og:image:type" content="image/png"', false)
            ->assertSee('property="og:image:width" content="1200"', false)
            ->assertSee('property="og:image:height" content="630"', false)
            ->assertSee('assets/img/relxcrm-og.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false)
            ->assertSee('name="twitter:image:alt"', false)
            ->assertSee('application/ld+json', false)
            ->assertSee('"@type":"SoftwareApplication"', false)
            ->assertSee('"@type":"FAQPage"', false)
            ->assertSee('"@type":"Organization"', false)
            ->assertSee('How Ad-to-Revenue Attribution Works', false);
    }

    public function test_open_graph_preview_image_and_https_share_metadata_are_valid(): void
    {
        $this->seed(SubscriptionPlanSeeder::class);

        $ogPath = public_path('assets/img/relxcrm-og.png');
        $this->assertFileExists($ogPath);

        $imageInfo = @getimagesize($ogPath);
        $this->assertIsArray($imageInfo);
        $this->assertSame(1200, $imageInfo[0]);
        $this->assertSame(630, $imageInfo[1]);
        $this->assertSame(IMAGETYPE_PNG, $imageInfo[2]);
        $this->assertLessThan(300 * 1024, filesize($ogPath));

        $response = $this->withHeaders([
            'Host' => 'relxcrm.com',
            'X-Forwarded-Host' => 'relxcrm.com',
            'X-Forwarded-Proto' => 'https',
        ])->get('https://relxcrm.com/');

        $response->assertOk()
            ->assertSee('<meta property="og:url" content="https://relxcrm.com">', false)
            ->assertSee('<meta property="og:image" content="https://relxcrm.com/assets/img/relxcrm-og.png">', false)
            ->assertSee('<meta property="og:image:secure_url" content="https://relxcrm.com/assets/img/relxcrm-og.png">', false)
            ->assertSee('<meta property="og:image:width" content="1200">', false)
            ->assertSee('<meta property="og:image:height" content="630">', false)
            ->assertSee('<meta name="twitter:image" content="https://relxcrm.com/assets/img/relxcrm-og.png">', false);
    }

    public function test_sitemap_xml_returns_valid_public_urls(): void
    {
        $response = $this->get('/sitemap.xml');

        $response->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">', false)
            ->assertSee(route('home'), false)
            ->assertSee(route('guide.workflow'), false)
            ->assertSee(route('guide.faq'), false)
            ->assertSee(route('legal.verification'), false)
            ->assertSee(route('legal.privacy'), false)
            ->assertSee(route('legal.terms'), false)
            ->assertSee(route('legal.billing'), false);
    }

    public function test_robots_txt_and_llms_txt_exist_with_expected_geo_directives(): void
    {
        $this->assertFileExists(public_path('robots.txt'));
        $this->assertFileExists(public_path('llms.txt'));

        $robots = file_get_contents(public_path('robots.txt'));
        $this->assertIsString($robots);
        $this->assertStringContainsString('Sitemap: https://relxcrm.com/sitemap.xml', $robots);
        $this->assertStringContainsString('Disallow: /ajax/', $robots);
        $this->assertStringContainsString('Disallow: /go/', $robots);

        $llms = file_get_contents(public_path('llms.txt'));
        $this->assertIsString($llms);
        $this->assertStringContainsString('RELXCRM', $llms);
        $this->assertStringContainsString('Freemium Plan', $llms);
        $this->assertStringContainsString('Starter Plan', $llms);
        $this->assertStringContainsString('Gold Plan', $llms);
    }

    public function test_auth_and_public_capture_pages_set_noindex_robots_meta(): void
    {
        $this->get('/login')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('assets/img/relxcrm-og.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);

        $this->get('/register')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('assets/img/relxcrm-og.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);

        $org = Organization::create([
            'name' => 'Capture SEO Org',
            'slug' => 'capture-seo-org',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
        ]);

        $link = TrackingLink::create([
            'organization_id' => $org->id,
            'name' => 'Capture Link',
            'channel' => 'whatsapp',
            'code' => 'CAPSEO1',
            'slug' => 'cap-seo-1',
            'destination_url' => 'https://wa.me/919876543210',
            'is_active' => true,
        ]);

        $this->get('/go/' . $link->slug)
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false)
            ->assertSee('property="og:title"', false)
            ->assertSee('assets/img/relxcrm-og.png', false)
            ->assertSee('name="twitter:card" content="summary_large_image"', false);
    }

    public function test_locale_helper_format_money_respects_currency_and_indian_grouping(): void
    {
        $this->assertSame('₹1,25,000.00', LocaleHelper::formatMoney(125000, 'INR'));
        $this->assertSame('$1,250.00', LocaleHelper::formatMoney(1250, 'USD'));
        $this->assertSame('€99.50', LocaleHelper::formatMoney(99.5, 'EUR'));
        $this->assertSame('AED 500.00', LocaleHelper::formatMoney(500, 'AED'));
    }
}
