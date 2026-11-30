<?php

namespace DevlupSoft\UaAdapter\Adapters;

use DevlupSoft\UaAdapter\Contracts\UserAgentParserInterface;
use DevlupSoft\UaAdapter\Drivers\MatomoDetectorAdapter;
use Illuminate\Support\Facades\Log;

final class UaDetectorAdapter implements UserAgentParserInterface
{
    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function parse(string $userAgent): array
    {
        if ($userAgent !== '' && class_exists(\DeviceDetector\DeviceDetector::class)) {
            try {
                return (new MatomoDetectorAdapter($userAgent))->toTuple();
            } catch (\Throwable $e) {
                Log::warning('MatomoDetectorAdapter failed; falling back to heuristic UA parser.', [
                    'error' => $e->getMessage(),
                ]);
            }
        }

        return $this->parseHeuristic($userAgent);
    }

    /**
     * @return array{0: string, 1: string, 2: string}
     */
    private function parseHeuristic(string $userAgent): array
    {
        $lower = strtolower($userAgent);

        $device = match (true) {
            $lower === '' => 'Desktop',
            str_contains($lower, 'postman') || str_contains($lower, 'curl') || str_contains($lower, 'python-requests') || str_contains($lower, 'guzzle') => 'API Client',
            str_contains($lower, 'ipad') || str_contains($lower, 'tablet') => 'Tablet',
            str_contains($lower, 'mobile') || str_contains($lower, 'android') || str_contains($lower, 'iphone') => 'Mobile',
            str_contains($lower, 'bot') || str_contains($lower, 'crawl') || str_contains($lower, 'spider') => 'Bot',
            default => 'Desktop',
        };

        $os = match (true) {
            str_contains($lower, 'iphone') || str_contains($lower, 'ipad') || str_contains($lower, 'ios') => 'iOS',
            str_contains($lower, 'android') => 'Android',
            str_contains($lower, 'windows') => 'Windows',
            str_contains($lower, 'macintosh') || str_contains($lower, 'mac os') => 'macOS',
            str_contains($lower, 'cros') => 'ChromeOS',
            str_contains($lower, 'linux') => 'Linux',
            default => 'Other',
        };

        $browser = match (true) {
            str_contains($lower, 'postman') || str_contains($lower, 'curl') => 'Postman / cURL',
            str_contains($lower, 'whatsapp') => 'WhatsApp',
            str_contains($lower, 'edg') => 'Edge',
            str_contains($lower, 'chrome') && ! str_contains($lower, 'edg') => 'Chrome',
            str_contains($lower, 'safari') && ! str_contains($lower, 'chrome') => 'Safari',
            str_contains($lower, 'firefox') => 'Firefox',
            default => 'Other',
        };

        return [$device, $os, $browser];
    }
}
