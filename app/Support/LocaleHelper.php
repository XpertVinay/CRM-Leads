<?php

namespace App\Support;

use Carbon\CarbonInterface;
use Illuminate\Http\Request;

class LocaleHelper
{
    /**
     * Normalize a raw locale string (e.g. "hi_latn", "en-in") to a supported key.
     */
    public static function normalize(?string $locale): ?string
    {
        if (!is_string($locale) || trim($locale) === '') {
            return null;
        }

        $clean = str_replace('-', '_', trim($locale));
        $supported = array_keys(config('localization.supported', []));

        foreach ($supported as $code) {
            if (strcasecmp($clean, $code) === 0) {
                return $code;
            }
        }

        return null;
    }

    /**
     * Determine whether the first-visit language selection popup should be displayed.
     */
    public static function shouldShowSelectionPopup(Request $request): bool
    {
        $cookieName = (string) config('localization.cookie_name', 'crm_locale');

        if ($request->hasSession() && $request->session()->get('locale_selected', false)) {
            return false;
        }

        if ($request->cookie($cookieName)) {
            return false;
        }

        if ($request->user() && self::normalize($request->user()->locale) !== null) {
            return false;
        }

        return true;
    }

    /**
     * Format a numeric amount using the Indian numbering system (1,25,000.00).
     */
    public static function formatInr(float|int|string|null $amount, bool $withSymbol = true, int $decimals = 2): string
    {
        if ($amount === null || $amount === '') {
            return $withSymbol ? '₹0.00' : '0.00';
        }

        $value = (float) $amount;
        $negative = $value < 0;
        $abs = abs($value);

        $formatted = number_format($abs, $decimals, '.', '');
        [$intPart, $decPart] = array_pad(explode('.', $formatted), 2, '');

        if (strlen($intPart) > 3) {
            $lastThree = substr($intPart, -3);
            $rest = substr($intPart, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest) ?? $rest;
            $intPart = $rest . ',' . $lastThree;
        }

        $result = $decimals > 0 ? $intPart . '.' . $decPart : $intPart;
        $prefix = ($negative ? '-' : '') . ($withSymbol ? '₹' : '');

        return $prefix . $result;
    }

    /**
     * Format a monetary amount using the given or active organization currency.
     */
    public static function formatMoney(
        float|int|string|null $amount,
        ?string $currency = null,
        int $decimals = 2,
    ): string {
        $resolvedCurrency = strtoupper(trim((string) ($currency ?? '')));
        if ($resolvedCurrency === '') {
            $tenant = app()->bound(\App\Modules\Tenancy\Context\TenantContext::class)
                ? app(\App\Modules\Tenancy\Context\TenantContext::class)->getTenant()
                : null;
            $resolvedCurrency = strtoupper(trim((string) ($tenant?->currency ?: 'INR')));
        }

        if ($resolvedCurrency === 'INR') {
            return self::formatInr($amount, true, $decimals);
        }

        $value = (float) ($amount ?? 0);
        $negative = $value < 0;
        $formatted = number_format(abs($value), $decimals);
        $symbol = match ($resolvedCurrency) {
            'USD' => '$',
            'EUR' => '€',
            'GBP' => '£',
            default => $resolvedCurrency . ' ',
        };

        return ($negative ? '-' : '') . $symbol . $formatted;
    }

    /**
     * Format a date/datetime in Indian standard dd/mm/yyyy format.
     */
    public static function formatDate(?CarbonInterface $date, string $format = 'd/m/Y'): string
    {
        if ($date === null) {
            return '—';
        }

        return $date->format($format);
    }

    /**
     * Translation keys used on the client side via window.CRM.t() / jQuery Validator.
     * Scoped to JS-consumed keys so HTML-only strings never leak into DOM markup or bloat pages.
     *
     * @var array<int, string>
     */
    private const JS_TRANSLATION_KEYS = [
        'Account created successfully.',
        'Account deleted.',
        'Account updated.',
        'Alerted',
        'Audit log saved.',
        'Call',
        'Campaign created successfully.',
        'Cannot delete.',
        'Connection failed.',
        'Contact created.',
        'Contact deleted.',
        'Contact updated.',
        'Deal created.',
        'Delete',
        'Delete this account?',
        'Delete this contact?',
        'Delete this pipeline?',
        'Delete this template?',
        'Due Alerted',
        'Edit',
        'Edit WhatsApp Template',
        'Error creating account.',
        'Error deleting account.',
        'Error deleting template.',
        'Error saving audit log.',
        'Error saving template.',
        'Error updating account.',
        'Feedback saved!',
        'Follow-up alert background job dispatched.',
        'Follow-up alert job queued.',
        'Follow-up marked completed.',
        'Follow-up reminder job queued.',
        'Follow-up scheduled.',
        'Global overdue invoice alerts queued.',
        'Invite link:',
        'Invoice created and notification queued.',
        'Invoice marked as paid.',
        'Lead',
        'Lead message note deleted.',
        'Lead message note saved.',
        'Lost',
        'Mark Complete',
        'Mark Paid',
        'Mark all read',
        'Member role updated.',
        'New Audit Log',
        'New WhatsApp Template',
        'Next',
        'No activities recorded yet.',
        'No campaigns yet.',
        'No data for selected filters.',
        'No discussion messages recorded yet.',
        'No follow-up alert jobs run yet.',
        'No follow-ups found.',
        'No invoices found.',
        'No matches found.',
        'No notifications.',
        'Not yet alerted',
        'Notification',
        'Notification dispatched.',
        'Notification sent.',
        'Notifications',
        'Notify',
        'Open',
        'Org',
        'Organization invoice issued and notification sent.',
        'Overdue Alerted',
        'Overdue invoice alerts job queued.',
        'Overdue invoice job queued.',
        'Pagination Navigation',
        'Password and confirmation do not match.',
        'Password must be at least 8 characters.',
        'Pipeline created.',
        'Pipeline deleted.',
        'Pipeline updated.',
        'Platform-wide',
        'Please enter :field.',
        'Please enter a valid URL.',
        'Please enter a valid date.',
        'Please enter a valid email address.',
        'Please enter a valid number.',
        'Please enter a valid phone or WhatsApp number.',
        'Please enter a valid step value.',
        'Please enter a value between {0} and {1} characters long.',
        'Please enter a value between {0} and {1}.',
        'Please enter a value greater than or equal to {0}.',
        'Please enter a value less than or equal to {0}.',
        'Please enter at least {0} characters.',
        'Please enter no more than {0} characters.',
        'Please enter only digits.',
        'Please enter the same value again.',
        'Please fix this field.',
        'Please select :field.',
        'Prev',
        'Request failed.',
        'Rows per page',
        'Saved!',
        'Send Alert',
        'Showing',
        'Stage name',
        'Stale days',
        'Subscription invoice generation queued.',
        'Sync failed.',
        'System',
        'Tap Share then "Add to Home Screen" for quick app access.',
        'Tap the Share icon and choose "Add to Home Screen" to install.',
        'This field is required.',
        'Token (copy now):',
        'Unable to save profile.',
        'Unable to submit feedback.',
        'Unassigned',
        'Use lowercase letters, numbers, and underscores, starting with a letter.',
        'View',
        'Won',
        'ms',
        'of',
        'page',
    ];

    /**
     * @var array<string, array<string, string>>
     */
    private static array $jsTranslationCache = [];

    /**
     * Return the JS translation dictionary for the active locale.
     *
     * @return array<string, string>
     */
    public static function jsTranslations(?string $locale = null): array
    {
        $locale = self::normalize($locale ?? app()->getLocale())
            ?? self::normalize((string) config('localization.default', 'en_IN'))
            ?? 'en_IN';

        if (isset(self::$jsTranslationCache[$locale])) {
            return self::$jsTranslationCache[$locale];
        }

        $path = lang_path($locale . '.json');
        if (!is_file($path)) {
            return self::$jsTranslationCache[$locale] = [];
        }

        $decoded = json_decode((string) file_get_contents($path), true);
        if (!is_array($decoded)) {
            return self::$jsTranslationCache[$locale] = [];
        }

        return self::$jsTranslationCache[$locale] = array_intersect_key(
            $decoded,
            array_flip(self::JS_TRANSLATION_KEYS)
        );
    }
}
