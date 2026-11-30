<?php

namespace DevlupSoft\UaAdapter\Drivers;

use DeviceDetector\DeviceDetector;

class MatomoDetectorAdapter extends DeviceDetector
{
    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function toTuple(): array
    {
        $this->parse();

        if ($this->isBot()) {
            return ['Bot', 'Other', (string) ($this->getBot()['name'] ?? 'Bot')];
        }

        $device = match (true) {
            $this->isTablet() => 'Tablet',
            $this->isMobile() => 'Mobile',
            default => 'Desktop',
        };

        $os = (string) ($this->getOs('name') ?: 'Other');
        if ($os === 'Mac') {
            $os = 'macOS';
        }
        $browser = (string) ($this->getClient('name') ?: 'Other');

        return [$device, $os, $browser];
    }
}
