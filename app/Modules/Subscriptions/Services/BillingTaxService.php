<?php

namespace App\Modules\Subscriptions\Services;

use App\Modules\Subscriptions\Models\PlatformBillingSetting;

class BillingTaxService
{
    public function settings(): PlatformBillingSetting
    {
        return PlatformBillingSetting::current();
    }

    /**
     * Compute tax and total charge from a subtotal in paise.
     *
     * @return array{
     *     gst_enabled: bool,
     *     gst_number: ?string,
     *     tax_label: string,
     *     tax_rate_percent: float,
     *     tax_amount_paise: int,
     *     total_paise: int,
     *     tax_note: string
     * }
     */
    public function calculateFromSubtotal(int $subtotalPaise, bool $isMandateOnly = false): array
    {
        $settings = $this->settings();
        $rate = $settings->effectiveTaxRate();
        $label = trim((string) ($settings->tax_label ?: 'GST'));

        $taxPaise = (! $isMandateOnly && $rate > 0 && $subtotalPaise > 0)
            ? (int) round(($subtotalPaise * $rate) / 100)
            : 0;

        $totalPaise = $isMandateOnly ? 100 : ($subtotalPaise + $taxPaise);

        return [
            'gst_enabled' => (bool) $settings->gst_enabled && $rate > 0,
            'gst_number' => $settings->gst_number ?: null,
            'tax_label' => $label,
            'tax_rate_percent' => $rate,
            'tax_amount_paise' => $taxPaise,
            'total_paise' => $totalPaise,
            'tax_note' => $this->summaryNote($settings),
        ];
    }

    public function summaryNote(?PlatformBillingSetting $settings = null): string
    {
        $settings ??= $this->settings();
        $rate = $settings->effectiveTaxRate();
        $label = trim((string) ($settings->tax_label ?: 'GST'));

        if ($settings->gst_enabled && $rate > 0) {
            $rateText = fmod($rate, 1.0) === 0.0 ? (string) (int) $rate : number_format($rate, 2);
            $gstinPart = $settings->gst_number ? __(' (GSTIN: :gstin)', ['gstin' => $settings->gst_number]) : '';

            return __(':rate% :label applies in addition to listed prices:gstin.', [
                'rate' => $rateText,
                'label' => $label,
                'gstin' => $gstinPart,
            ]);
        }

        if ($settings->tax_note) {
            return __((string) $settings->tax_note);
        }

        return __('No GST charged currently (below GST registration threshold).');
    }
}
