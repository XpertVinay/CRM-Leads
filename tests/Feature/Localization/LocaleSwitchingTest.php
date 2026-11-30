<?php

namespace Tests\Feature\Localization;

use App\Models\Organization;
use App\Models\User;
use App\Modules\Tracking\Models\TrackingLink;
use App\Support\LocaleHelper;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Support\WithTenancyHelpers;
use Tests\TestCase;

class LocaleSwitchingTest extends TestCase
{
    use RefreshDatabase, WithTenancyHelpers;

    public function test_first_visit_shows_language_selection_popup_and_uses_en_in_default(): void
    {
        $response = $this->get('/login');

        $response->assertOk()
            ->assertSee('id="crm-lang-modal"', false)
            ->assertSee('Choose your preferred language')
            ->assertSee('Continue in Hinglish')
            ->assertSee('<html lang="en-IN">', false);
    }

    public function test_guest_can_switch_to_hinglish_and_hindi_and_popup_hides(): void
    {
        $this->post('/locale', ['locale' => 'hi_Latn'])
            ->assertRedirect()
            ->assertCookie('crm_locale', 'hi_Latn');

        $this->get('/login')
            ->assertOk()
            ->assertDontSee('id="crm-lang-modal"', false)
            ->assertSee('<html lang="hi-Latn">', false)
            ->assertSee('Wapas swagat hai')
            ->assertSee('Sign In karein');

        $this->post('/locale', ['locale' => 'hi'])
            ->assertRedirect()
            ->assertCookie('crm_locale', 'hi');

        $this->get('/login')
            ->assertOk()
            ->assertSee('<html lang="hi">', false)
            ->assertSee('वापसी पर स्वागत है')
            ->assertSee('साइन इन करें');
    }

    public function test_authenticated_user_locale_persists_in_database(): void
    {
        $user = User::factory()->create(['locale' => null]);

        $this->actingAs($user)
            ->postJson('/locale', ['locale' => 'hi'])
            ->assertOk()
            ->assertJson(['locale' => 'hi']);

        $this->assertSame('hi', $user->fresh()->locale);

        $this->actingAs($user->fresh())
            ->get('/organizations')
            ->assertOk()
            ->assertDontSee('id="crm-lang-modal"', false)
            ->assertSee('<html lang="hi">', false)
            ->assertSee('साइन आउट');
    }

    public function test_invalid_locale_is_rejected_with_422_for_json(): void
    {
        $this->postJson('/locale', ['locale' => 'fr_FR'])
            ->assertStatus(422);
    }

    public function test_public_lead_capture_supports_lang_query_parameter(): void
    {
        $org = Organization::create([
            'name' => 'Test India Org',
            'slug' => 'test-india-org',
            'timezone' => 'Asia/Kolkata',
            'currency' => 'INR',
        ]);

        $link = TrackingLink::create([
            'organization_id' => $org->id,
            'name' => 'Test India Link',
            'channel' => 'whatsapp',
            'code' => 'TEST123',
            'slug' => 'test-india-link',
            'destination_url' => 'https://wa.me/919876543210',
            'is_active' => true,
        ]);

        $this->get('/go/'.$link->slug.'?lang=hi')
            ->assertOk()
            ->assertSee('<html lang="hi">', false)
            ->assertSee('पूरा नाम')
            ->assertSee('व्हाट्सएप पर जाएं');

        $this->get('/go/'.$link->slug.'?lang=hi_Latn')
            ->assertOk()
            ->assertSee('<html lang="hi-Latn">', false)
            ->assertSee('Poora Naam')
            ->assertSee('WhatsApp par Jaayein');
    }

    public function test_translation_json_files_have_identical_keys_and_non_empty_values(): void
    {
        $locales = ['en_IN', 'hi_Latn', 'hi'];
        $dictionaries = [];

        foreach ($locales as $locale) {
            $path = lang_path($locale.'.json');
            $this->assertFileExists($path);
            $decoded = json_decode((string) file_get_contents($path), true);
            $this->assertIsArray($decoded);
            $dictionaries[$locale] = $decoded;
        }

        $baseKeys = array_keys($dictionaries['en_IN']);
        sort($baseKeys);

        foreach ($locales as $locale) {
            $keys = array_keys($dictionaries[$locale]);
            sort($keys);
            $this->assertSame($baseKeys, $keys, "Key mismatch in {$locale}.json");

            foreach ($dictionaries[$locale] as $key => $value) {
                $this->assertNotSame('', trim((string) $value), "Empty translation for '{$key}' in {$locale}.json");
            }
        }
    }

    public function test_indian_formatting_helpers(): void
    {
        $this->assertSame('₹1,25,000.00', LocaleHelper::formatInr(125000));
        $this->assertSame('₹12,34,567.50', LocaleHelper::formatInr(1234567.5));
        $this->assertSame('25/11/2026', LocaleHelper::formatDate(Carbon::create(2026, 11, 25)));
    }

    public function test_landing_page_renders_all_sections_in_en_in_hinglish_and_hindi(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="en-IN">', false)
            ->assertSee('Built for Indian sales &amp; business teams', false)
            ->assertSee('Up to 25 leads/month')
            ->assertSee('Up to 75 leads/month')
            ->assertSee('₹300 / extra lead')
            ->assertSee('₹220 / extra lead')
            ->assertSee('Questions Business Owners Ask Us Most');

        $this->post('/locale', ['locale' => 'hi_Latn'])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="hi-Latn">', false)
            ->assertSee('Indian business aur sales teams ke liye')
            ->assertSee('25 leads/mahina tak')
            ->assertSee('75 leads/mahina tak')
            ->assertSee('Aksar Poochhe Jaane Wale Sawaal')
            ->assertSee('Software aur IT Services')
            ->assertSee('Hamesha Free')
            ->assertSee('₹0 Day-1')
            ->assertSee('Aaj Due')
            ->assertSee('₹0 Freemium Plan mein kya shamil hai');

        $this->post('/locale', ['locale' => 'hi'])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('<html lang="hi">', false)
            ->assertSee('भारतीय बिज़नेस और सेल्स टीमों के लिए')
            ->assertSee('प्रति माह 25 लीड्स तक')
            ->assertSee('प्रति माह 75 लीड्स तक')
            ->assertSee('अक्सर पूछे जाने वाले सवाल')
            ->assertSee('सॉफ्टवेयर और IT सेवाएं')
            ->assertSee('हमेशा मुफ़्त')
            ->assertSee('₹0 डे-1')
            ->assertSee('आज देय')
            ->assertSee('₹0 फ्रीमियम प्लान में क्या शामिल है');
    }

    public function test_authenticated_crm_pages_render_translated_content_in_hi_and_hi_latn(): void
    {
        $tenant = $this->createOrgWithUser();
        $user = $tenant['user'];
        $org = $tenant['organization'];

        $user->update(['locale' => 'hi']);
        $this->actingAsOrgMember($user->fresh(), $org);

        $this->get('/leads')
            ->assertOk()
            ->assertSee('लीड जोड़ें')
            ->assertSee('डुअल-मोड लीड इनबॉक्स');

        $this->get('/contacts')
            ->assertOk()
            ->assertSee('संपर्क बनाएं')
            ->assertSee('संपर्क खोजें...')
            ->assertSee('पसंदीदा चैनल');

        $this->get('/follow-ups')
            ->assertOk()
            ->assertSee('फ़ॉलो-अप शेड्यूल करें')
            ->assertSee('अभी अलर्ट जॉब चलाएं');

        $this->get('/campaigns')
            ->assertOk()
            ->assertSee('अभियान बनाएं')
            ->assertSee('अभियान लोड हो रहे हैं...');

        $user->update(['locale' => 'hi_Latn']);
        $this->actingAsOrgMember($user->fresh(), $org);

        $this->get('/leads')
            ->assertOk()
            ->assertSee('Lead jodein')
            ->assertSee('Dual-Mode Lead Inbox (B2B &amp; B2C)', false);

        $this->get('/contacts')
            ->assertOk()
            ->assertSee('Contact banayein')
            ->assertSee('Contacts khojein...')
            ->assertSee('Pasandida Channel');

        $this->get('/follow-ups')
            ->assertOk()
            ->assertSee('Follow-up schedule karein')
            ->assertSee('Abhi Alert Job chalayein');

        $this->get('/campaigns')
            ->assertOk()
            ->assertSee('Campaign banayein')
            ->assertSee('Campaigns load ho rahe hain...');
    }
}
