<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Knowledge;

use App\Modules\AiCopilot\DTOs\CopilotContext;

/**
 * CopilotTranslator
 *
 * Provides localized response templates for all deterministic AI Copilot agents
 * across RELXCRM's supported locales:
 *   - en_IN   (English - India)
 *   - hi_Latn (Hinglish)
 *   - hi      (Hindi - Devanagari)
 */
final class CopilotTranslator
{
    /**
     * Pick localized string by key with optional `:param` placeholders.
     *
     * @param  array<string, string|int|float>  $replace
     */
    public static function get(string $key, CopilotContext|string $localeOrContext, array $replace = []): string
    {
        $locale = $localeOrContext instanceof CopilotContext
            ? $localeOrContext->normalizedLocale()
            : match ($localeOrContext) {
                'hi'                  => 'hi',
                'hi_Latn', 'hinglish' => 'hi_Latn',
                default               => 'en_IN',
            };

        $messages = self::messages();
        $template = $messages[$key][$locale]
            ?? $messages[$key]['en_IN']
            ?? $key;

        foreach ($replace as $placeholder => $value) {
            $template = str_replace(':' . $placeholder, (string) $value, $template);
        }

        return $template;
    }

    /**
     * @return array<string, array<string, string>>
     */
    private static function messages(): array
    {
        return [
            'select_org' => [
                'en_IN'   => 'Please select an organization first.',
                'hi_Latn' => 'Pehle ek organization select karein.',
                'hi'      => 'कृपया पहले एक संगठन (Organization) चुनें।',
            ],
            'nav_unknown' => [
                'en_IN'   => "I'm not sure which page to take you to. Try saying something like 'go to leads', 'show tracking links', or 'open analytics'.",
                'hi_Latn' => "Mujhe samajh nahi aaya kis page par jaana hai. Aise bolein: 'leads pe jao', 'tracking links dikhao', ya 'analytics kholo'.",
                'hi'      => "मुझे समझ नहीं आया कि आपको किस पेज पर ले जाना है। ऐसा पूछें: 'leads पर जाओ', 'tracking links दिखाओ', या 'analytics खोलो'।",
            ],
            'nav_unavailable' => [
                'en_IN'   => 'I found where you need to go, but that page may not be available with your current plan or permissions.',
                'hi_Latn' => 'Page mil gaya, lekin shayad aapke current plan ya permissions mein yeh available nahi hai.',
                'hi'      => 'पेज मिल गया, लेकिन शायद यह आपके वर्तमान प्लान या अनुमतियों में उपलब्ध नहीं है।',
            ],
            'nav_taking_you' => [
                'en_IN'   => 'Taking you to **:label** now ↗',
                'hi_Latn' => 'Abhi aapko **:label** par le ja raha hoon ↗',
                'hi'      => 'अभी आपको **:label** पर ले जा रहा हूँ ↗',
            ],
            'perm_tracking_create' => [
                'en_IN'   => "You don't have permission to create tracking links. Ask your Org Admin to grant 'tracking_links.create'.",
                'hi_Latn' => "Aapke paas tracking link banane ki permission nahi hai. Apne Org Admin se 'tracking_links.create' permission maangein.",
                'hi'      => "आपके पास ट्रैकिंग लिंक बनाने की अनुमति नहीं है। अपने Org Admin से 'tracking_links.create' अनुमति माँगें।",
            ],
            'tracking_form_channel' => [
                'en_IN'   => "Let's create a **:channel** tracking link! Fill in the details below:",
                'hi_Latn' => 'Chaliye **:channel** ke liye tracking link banate hain! Neeche details bharein:',
                'hi'      => 'आइए **:channel** के लिए ट्रैकिंग लिंक बनाते हैं! नीचे विवरण भरें:',
            ],
            'tracking_form_generic' => [
                'en_IN'   => "Let's create a tracking link! Fill in the details below:",
                'hi_Latn' => 'Chaliye naya tracking link banate hain! Neeche details bharein:',
                'hi'      => 'आइए एक ट्रैकिंग लिंक बनाते हैं! नीचे विवरण भरें:',
            ],
            'perm_leads_view' => [
                'en_IN'   => "You don't have permission to view leads.",
                'hi_Latn' => 'Aapke paas leads dekhne ki permission nahi hai.',
                'hi'      => 'आपके पास लीड्स देखने की अनुमति नहीं है।',
            ],
            'leads_status_summary' => [
                'en_IN'   => 'You have **:total :label** lead(s) 📋:today_part',
                'hi_Latn' => 'Aapke paas abhi **:total :label** leads hain 📋:today_part',
                'hi'      => 'आपके पास अभी **:total :label** लीड्स हैं 📋:today_part',
            ],
            'leads_today_suffix' => [
                'en_IN'   => ' — :today added today.',
                'hi_Latn' => ' — :today aaj aaye hain.',
                'hi'      => ' — :today आज जोड़े गए हैं।',
            ],
            'leads_total_summary' => [
                'en_IN'   => 'You have **:total total leads** 📋:today_part:overdue_part',
                'hi_Latn' => 'Aapke paas total **:total leads** hain 📋:today_part:overdue_part',
                'hi'      => 'आपके पास कुल **:total लीड्स** हैं 📋:today_part:overdue_part',
            ],
            'leads_overdue_suffix' => [
                'en_IN'   => ' ⚠️ :overdue pending leads are overdue.',
                'hi_Latn' => ' ⚠️ :overdue pending leads overdue hain.',
                'hi'      => ' ⚠️ :overdue पेंडिंग लीड्स ओवरड्यू हैं।',
            ],
            'perm_follow_ups_view' => [
                'en_IN'   => "You don't have permission to view follow-ups.",
                'hi_Latn' => 'Aapke paas follow-ups dekhne ki permission nahi hai.',
                'hi'      => 'आपके पास फॉलो-अप देखने की अनुमति नहीं है।',
            ],
            'follow_ups_today' => [
                'en_IN'   => 'You have **:count follow-up(s)** due today 📅',
                'hi_Latn' => 'Aaj aapke **:count follow-up(s)** due hain 📅',
                'hi'      => 'आज आपके **:count फॉलो-अप** निर्धारित हैं 📅',
            ],
            'follow_ups_overdue' => [
                'en_IN'   => '⚠️ You have **:count overdue follow-up(s)** that need attention!',
                'hi_Latn' => '⚠️ Aapke **:count overdue follow-up(s)** hain jin par turant dhyan dena chahiye!',
                'hi'      => '⚠️ आपके **:count ओवरड्यू फॉलो-अप** हैं जिन पर ध्यान देना ज़रूरी है!',
            ],
            'follow_ups_all' => [
                'en_IN'   => 'You have **:total pending follow-up(s)** 📋:detail',
                'hi_Latn' => 'Aapke paas **:total pending follow-up(s)** hain 📋:detail',
                'hi'      => 'आपके पास **:total पेंडिंग फॉलो-अप** हैं 📋:detail',
            ],
            'campaigns_empty' => [
                'en_IN'   => "You don't have any campaigns yet. Let's create your first one! Start by making a tracking link for your campaign.",
                'hi_Latn' => 'Abhi koi campaign nahi hai. Chaliye apna pehla campaign tracking link banakar shuru karein!',
                'hi'      => 'अभी कोई कैंपेन नहीं है। आइए अपने कैंपेन के लिए पहला ट्रैकिंग लिंक बनाकर शुरुआत करें!',
            ],
            'campaigns_summary' => [
                'en_IN'   => 'Here are your top campaigns 📊 — **:name** is your most recent.',
                'hi_Latn' => 'Yeh rahe aapke top campaigns 📊 — **:name** sabse recent hai.',
                'hi'      => 'ये रहे आपके प्रमुख कैंपेन 📊 — **:name** सबसे नया है।',
            ],
            'analytics_summary' => [
                'en_IN'   => "Here's your analytics 📊",
                'hi_Latn' => 'Yeh raha aapka analytics 📊',
                'hi'      => 'यह रहा आपका एनालिटिक्स 📊',
            ],
            'analytics_win_rate' => [
                'en_IN'   => 'your pipeline win rate is **:rate%**',
                'hi_Latn' => 'aapka pipeline win rate **:rate%** hai',
                'hi'      => 'आपका पाइपलाइन विन रेट **:rate%** है',
            ],
            'perm_deals_view' => [
                'en_IN'   => "You don't have permission to view deals.",
                'hi_Latn' => 'Aapke paas deals dekhne ki permission nahi hai.',
                'hi'      => 'आपके पास डील्स देखने की अनुमति नहीं है।',
            ],
            'deals_no_stale' => [
                'en_IN'   => '✅ Great news — no stale deals in your pipeline right now! All deals are progressing.',
                'hi_Latn' => '✅ Badhiya khabar — abhi koi stale deal nahi hai! Saari deals aage badh rahi hain.',
                'hi'      => '✅ अच्छी खबर — अभी आपकी पाइपलाइन में कोई रुकी हुई (stale) डील नहीं है!',
            ],
            'deals_stale' => [
                'en_IN'   => "⚠️ You have **:count stale deal(s)** that haven't moved in a while. I recommend reaching out to these contacts today.",
                'hi_Latn' => '⚠️ Aapki **:count stale deal(s)** kaafi time se ruki hui hain. Aaj in contacts se follow-up karein.',
                'hi'      => '⚠️ आपकी **:count डील(स)** काफी समय से एक ही चरण में रुकी हुई हैं। आज इनसे संपर्क करें।',
            ],
            'deals_won' => [
                'en_IN'   => "🎉 This month you've closed **:count deal(s)** worth **₹:amount**!",
                'hi_Latn' => '🎉 Is mahine aapne **₹:amount** ki **:count deal(s)** close ki hain!',
                'hi'      => '🎉 इस महीने आपने **₹:amount** मूल्य की **:count डील(स)** जीती हैं!',
            ],
            'deals_overview' => [
                'en_IN'   => 'Your pipeline has **:open open deal(s)** worth **₹:amount** total. Want to see the Kanban board?',
                'hi_Latn' => 'Aapki pipeline mein **:open open deal(s)** hain jinki total value **₹:amount** hai. Kanban board dekhein?',
                'hi'      => 'आपकी पाइपलाइन में कुल **₹:amount** की **:open खुली डील्स** हैं। क्या आप कैनबन बोर्ड देखना चाहते हैं?',
            ],
            'onboarding_welcome' => [
                'en_IN'   => "Welcome to **RELXCRM**! 🎉 Here's your quick-start checklist to get everything set up:",
                'hi_Latn' => '**RELXCRM** mein swagat hai! 🎉 Setup complete karne ke liye yeh quick-start checklist follow karein:',
                'hi'      => '**RELXCRM** में आपका स्वागत है! 🎉 सब कुछ सेटअप करने के लिए यह त्वरित चेकलिस्ट देखें:',
            ],
        ];
    }
}
