<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Knowledge;

/**
 * CrmKnowledgeBase
 *
 * Static knowledge about RELXCRM's features, routes, and workflows.
 * Used by ProductGuideAgent and IntentClassifierService.
 * Zero LLM calls for common FAQ-type questions.
 */
final class CrmKnowledgeBase
{
    /**
     * Named routes discovered from routes/web.php.
     * Maps route names to metadata for NavigationAgent.
     */
    public static function routes(): array
    {
        return [
            'dashboard'              => ['url' => '/dashboard',           'label' => 'Dashboard',              'icon' => 'home'],
            'leads.index'            => ['url' => '/leads',               'label' => 'Leads',                  'icon' => 'inbox'],
            'leads.show'             => ['url' => '/leads/{id}',          'label' => 'Lead Detail',            'icon' => 'inbox'],
            'contacts.index'         => ['url' => '/contacts',            'label' => 'Contacts',               'icon' => 'contacts'],
            'contacts.show'          => ['url' => '/contacts/{id}',       'label' => 'Contact Detail',         'icon' => 'contacts'],
            'accounts.index'         => ['url' => '/accounts',            'label' => 'Accounts',               'icon' => 'corporate_fare'],
            'accounts.show'          => ['url' => '/accounts/{id}',       'label' => 'Account Detail',         'icon' => 'corporate_fare'],
            'deals.index'            => ['url' => '/deals',               'label' => 'Deals / Pipeline',       'icon' => 'handshake'],
            'deals.show'             => ['url' => '/deals/{id}',          'label' => 'Deal Detail',            'icon' => 'handshake'],
            'pipelines.index'        => ['url' => '/pipelines',           'label' => 'Pipelines',              'icon' => 'account_tree'],
            'tracking-links.index'   => ['url' => '/tracking-links',      'label' => 'Tracking Links',         'icon' => 'link'],
            'campaigns.index'        => ['url' => '/campaigns',           'label' => 'Campaigns',              'icon' => 'campaign'],
            'campaigns.show'         => ['url' => '/campaigns/{id}',      'label' => 'Campaign Detail',        'icon' => 'campaign'],
            'follow-ups.index'       => ['url' => '/follow-ups',          'label' => 'Follow-Ups',             'icon' => 'schedule'],
            'analytics.attribution'  => ['url' => '/analytics/attribution', 'label' => 'Attribution Report',  'icon' => 'analytics'],
            'analytics.productivity' => ['url' => '/analytics/productivity', 'label' => 'Productivity',       'icon' => 'trending_up'],
            'analytics.executive'    => ['url' => '/analytics/executive', 'label' => 'Executive Summary',     'icon' => 'leaderboard'],
            'whatsapp.chat'          => ['url' => '/whatsapp/chat',       'label' => 'WhatsApp Chat',          'icon' => 'chat'],
            'whatsapp.settings'      => ['url' => '/whatsapp/settings',   'label' => 'WhatsApp Settings',     'icon' => 'settings'],
            'settings.organization'  => ['url' => '/settings/organization', 'label' => 'Organization Settings', 'icon' => 'business'],
            'settings.team'          => ['url' => '/settings/team',       'label' => 'Team Members',           'icon' => 'group'],
            'settings.custom-fields' => ['url' => '/settings/custom-fields', 'label' => 'Custom Fields',      'icon' => 'tune'],
            'invoices.index'         => ['url' => '/invoices',            'label' => 'Invoices',               'icon' => 'receipt'],
            'audit-logs.index'       => ['url' => '/audit-logs',          'label' => 'Audit Logs',             'icon' => 'history'],
            'subscription.index'     => ['url' => '/subscription',        'label' => 'Subscription & Billing', 'icon' => 'credit_card'],
            'reports.index'          => ['url' => '/reports',             'label' => 'Reports',                'icon' => 'assessment'],
        ];
    }

    /**
     * Intent → route mapping for NavigationAgent.
     * Keywords that confidently point to a specific route.
     */
    public static function navigationIntents(): array
    {
        return [
            // Leads
            'pending leads'          => ['route' => 'leads.index',          'params' => ['status' => 'pending']],
            'new leads'              => ['route' => 'leads.index',          'params' => ['status' => 'new']],
            'converted leads'        => ['route' => 'leads.index',          'params' => ['status' => 'converted']],
            'leads'                  => ['route' => 'leads.index',          'params' => []],
            'lead inbox'             => ['route' => 'leads.index',          'params' => []],
            // Follow-ups
            'follow-ups'             => ['route' => 'follow-ups.index',     'params' => []],
            'follow ups'             => ['route' => 'follow-ups.index',     'params' => []],
            'pending follow'         => ['route' => 'follow-ups.index',     'params' => ['status' => 'pending']],
            'today follow'           => ['route' => 'follow-ups.index',     'params' => ['due' => 'today']],
            'overdue follow'         => ['route' => 'follow-ups.index',     'params' => ['due' => 'overdue']],
            // Deals / Pipeline
            'deals'                  => ['route' => 'deals.index',          'params' => []],
            'pipeline'               => ['route' => 'deals.index',          'params' => []],
            'kanban'                 => ['route' => 'deals.index',          'params' => []],
            'stale deals'            => ['route' => 'deals.index',          'params' => ['stale' => '1']],
            // Contacts
            'contacts'               => ['route' => 'contacts.index',       'params' => []],
            // Accounts
            'accounts'               => ['route' => 'accounts.index',       'params' => []],
            'companies'              => ['route' => 'accounts.index',       'params' => []],
            // Tracking Links
            'tracking links'         => ['route' => 'tracking-links.index', 'params' => []],
            'tracking link'          => ['route' => 'tracking-links.index', 'params' => []],
            'campaign links'         => ['route' => 'tracking-links.index', 'params' => []],
            // Campaigns
            'campaigns'              => ['route' => 'campaigns.index',      'params' => []],
            'campaign performance'   => ['route' => 'analytics.attribution','params' => []],
            // Analytics
            'analytics'              => ['route' => 'analytics.executive',  'params' => []],
            'attribution'            => ['route' => 'analytics.attribution','params' => []],
            'productivity'           => ['route' => 'analytics.productivity','params' => []],
            'executive'              => ['route' => 'analytics.executive',  'params' => []],
            'reports'                => ['route' => 'reports.index',        'params' => []],
            // WhatsApp
            'whatsapp'               => ['route' => 'whatsapp.chat',        'params' => []],
            'chat'                   => ['route' => 'whatsapp.chat',        'params' => []],
            // Settings
            'team'                   => ['route' => 'settings.team',        'params' => []],
            'team members'           => ['route' => 'settings.team',        'params' => []],
            'organization settings'  => ['route' => 'settings.organization','params' => []],
            'custom fields'          => ['route' => 'settings.custom-fields','params' => []],
            'billing'                => ['route' => 'subscription.index',   'params' => []],
            'subscription'           => ['route' => 'subscription.index',   'params' => []],
            'invoices'               => ['route' => 'invoices.index',       'params' => []],
            'audit logs'             => ['route' => 'audit-logs.index',     'params' => []],
            'dashboard'              => ['route' => 'dashboard',            'params' => []],
        ];
    }

    /**
     * Frequently Asked Questions answered without LLM.
     */
    public static function faq(): array
    {
        return [
            'what is a tracking link' => 'A tracking link is a short URL you share in campaigns (Instagram, Google Ads, WhatsApp, etc.). When someone clicks it, RELXCRM records the visit and later connects it to the lead they become — so you know exactly which campaign generated which revenue.',
            'how to create tracking link' => 'Go to Tracking Links → click "New Link" → enter your destination URL, choose the campaign channel (Instagram, Google Ads, etc.), add UTM parameters, and click Create. RELXCRM will generate a short link like /l/your-slug.',
            'difference b2b b2c' => 'B2B leads are business-to-business: they require a company name, work email, and job title, and convert into an Account + Contact + Deal. B2C leads are individual consumers: they require a personal phone/email and convert into a standalone Contact.',
            'what is a touchpoint' => 'A touchpoint is any recorded interaction between a lead and your campaign: a tracking link click, a WhatsApp message, or a form submission. RELXCRM uses touchpoints to build accurate attribution.',
            'how to move lead to payment pending' => 'Open the Lead, click "Convert" to create a Deal, then drag the Deal card to the "Payment Pending" stage in your Pipeline Kanban board.',
            'how to add sales rep' => 'Go to Settings → Team → Invite Member → enter their email → assign the "Sales Representative" role → click Send Invite.',
            'why leads stopped coming' => 'Common reasons: (1) Your tracking link destination URL changed. (2) Your ad campaign paused. (3) Your lead capture form URL changed. (4) The campaign budget was exhausted. Check Tracking Links → click your link → view Click Analytics.',
            'what is roas' => 'ROAS stands for Return on Ad Spend. In RELXCRM, it is calculated as (revenue from closed-won deals attributed to a campaign) ÷ (campaign spend). Found in Analytics → Attribution Report.',
            'how to export leads' => 'Go to Leads → apply your filters → click the Export button (top-right) → choose CSV or Excel.',
            'how whatsapp works' => 'RELXCRM integrates with WhatsApp Cloud API. You connect your WhatsApp Business number in Settings → WhatsApp → Connect. After that, inbound messages appear in the WhatsApp Chat inbox. You can reply, use templates, and track conversation quality.',
            'what is 24 hour window' => 'WhatsApp\'s 24-hour service window means you can send free-form messages only within 24 hours of the customer\'s last message. After 24 hours, you must use pre-approved message templates.',
            'pipeline stages' => 'Pipeline stages are the steps a deal moves through (e.g., New Inquiry → Qualified → Proposal Sent → Payment Pending → Closed Won). You can customize stages in Settings → Pipelines.',
            'custom fields' => 'Custom Fields let you add organization-specific data fields to Leads, Contacts, Accounts, or Deals without changing the database. Go to Settings → Custom Fields to create them.',
        ];
    }

    /**
     * Context-aware quick action chips per route, localized for en_IN, hi_Latn, and hi.
     */
    public static function quickActionsForRoute(string $routeName, string $locale = 'en_IN'): array
    {
        $norm = match ($locale) {
            'hi'                  => 'hi',
            'hi_Latn', 'hinglish' => 'hi_Latn',
            default               => 'en_IN',
        };

        $map = [
            'leads' => [
                'en_IN'   => ['Show pending leads', 'New leads today', 'Export leads', 'Create follow-up'],
                'hi_Latn' => ['Pending leads dikhao', 'Aaj ke naye leads', 'Leads export karo', 'Follow-up banao'],
                'hi'      => ['पेंडिंग लीड्स दिखाओ', 'आज के नए लीड्स', 'लीड्स एक्सपोर्ट करें', 'फॉलो-अप बनाएँ'],
            ],
            'tracking-links' => [
                'en_IN'   => ['Create new link', 'Best performing link', 'Instagram link', 'Google Ads link'],
                'hi_Latn' => ['Naya link banao', 'Best link kaunsa hai', 'Instagram link banao', 'Google Ads link'],
                'hi'      => ['नया लिंक बनाएँ', 'सबसे अच्छा लिंक', 'Instagram लिंक बनाएँ', 'Google Ads लिंक'],
            ],
            'deals' => [
                'en_IN'   => ['Stale deals', 'Won this month', 'Move deal forward', 'Add new deal'],
                'hi_Latn' => ['Stale deals dikhao', 'Is mahine ki won deals', 'Deal aage badhao', 'Nayi deal'],
                'hi'      => ['रुकी हुई डील्स', 'इस महीने जीती डील्स', 'डील आगे बढ़ाएँ', 'नई डील'],
            ],
            'follow-ups' => [
                'en_IN'   => ["Today's follow-ups", 'Overdue follow-ups', 'Create follow-up'],
                'hi_Latn' => ['Aaj ke follow-ups', 'Overdue follow-ups', 'Follow-up banao'],
                'hi'      => ['आज के फॉलो-अप', 'ओवरड्यू फॉलो-अप', 'फॉलो-अप बनाएँ'],
            ],
            'analytics' => [
                'en_IN'   => ['Best campaign', 'Conversion rate', 'Team performance', 'ROAS report'],
                'hi_Latn' => ['Best campaign kaunsa hai', 'Conversion rate kya hai', 'Team performance', 'ROAS report'],
                'hi'      => ['सर्वश्रेष्ठ कैंपेन', 'कन्वर्ज़न रेट', 'टीम परफॉर्मेंस', 'ROAS रिपोर्ट'],
            ],
            'campaigns' => [
                'en_IN'   => ['Campaign performance', 'Compare campaigns', 'Create tracking link'],
                'hi_Latn' => ['Campaign performance', 'Campaigns compare karo', 'Tracking link banao'],
                'hi'      => ['कैंपेन परफॉर्मेंस', 'कैंपेन तुलना करें', 'ट्रैकिंग लिंक बनाएँ'],
            ],
            'whatsapp' => [
                'en_IN'   => ['Pending messages', 'Start conversation', 'Sync templates'],
                'hi_Latn' => ['Pending messages', 'Chat shuru karo', 'Templates sync karo'],
                'hi'      => ['पेंडिंग संदेश', 'बातचीत शुरू करें', 'टेम्पलेट सिंक करें'],
            ],
            'dashboard' => [
                'en_IN'   => ['Pending tasks', 'Lead summary', 'Quick tour', "Today's follow-ups"],
                'hi_Latn' => ['Pending kaam', 'Leads summary', 'Quick tour', 'Aaj ke follow-ups'],
                'hi'      => ['पेंडिंग कार्य', 'लीड सारांश', 'त्वरित टूर', 'आज के फॉलो-अप'],
            ],
            'default' => [
                'en_IN'   => ['Show pending leads', 'Create tracking link', 'View analytics', 'Help'],
                'hi_Latn' => ['Pending leads dikhao', 'Tracking link banao', 'Analytics dikhao', 'Help chahiye'],
                'hi'      => ['पेंडिंग लीड्स दिखाओ', 'ट्रैकिंग लिंक बनाएँ', 'एनालिटिक्स देखें', 'मदद चाहिए'],
            ],
        ];

        $section = match (true) {
            str_starts_with($routeName, 'leads')          => 'leads',
            str_starts_with($routeName, 'tracking-links') => 'tracking-links',
            str_starts_with($routeName, 'deals')          => 'deals',
            str_starts_with($routeName, 'follow-ups')     => 'follow-ups',
            str_starts_with($routeName, 'analytics')      => 'analytics',
            str_starts_with($routeName, 'campaigns')      => 'campaigns',
            str_starts_with($routeName, 'whatsapp')       => 'whatsapp',
            str_starts_with($routeName, 'dashboard')      => 'dashboard',
            default                                       => 'default',
        };

        return $map[$section][$norm] ?? $map[$section]['en_IN'];
    }
}
