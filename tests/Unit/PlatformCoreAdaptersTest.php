<?php

namespace Tests\Unit;

use App\Support\Security\CsvSanitizer;
use App\Support\Security\DataEncrypter;
use DevlupSoft\BlindEncrypter\Contracts\DataEncrypterInterface;
use DevlupSoft\GeoIpAdapter\Adapters\GeoIpResolverAdapter;
use DevlupSoft\GeoIpAdapter\Contracts\GeoIpResolverInterface;
use DevlupSoft\SafeCsvExporter\Adapters\CsvExporterAdapter;
use DevlupSoft\SafeCsvExporter\Contracts\CsvSanitizerInterface;
use DevlupSoft\SafeCsvExporter\Contracts\TabularExporterInterface;
use DevlupSoft\UaAdapter\Adapters\UaDetectorAdapter;
use DevlupSoft\UaAdapter\Contracts\UserAgentParserInterface;
use Illuminate\Encryption\Encrypter;
use Tests\TestCase;

class PlatformCoreAdaptersTest extends TestCase
{
    public function test_container_resolves_all_four_independent_packages(): void
    {
        $this->assertInstanceOf(DataEncrypterInterface::class, app(DataEncrypterInterface::class));
        $this->assertInstanceOf(Encrypter::class, app(DataEncrypterInterface::class));
        $this->assertInstanceOf(DataEncrypter::class, app(DataEncrypterInterface::class));
        $this->assertInstanceOf(CsvSanitizerInterface::class, app(CsvSanitizerInterface::class));
        $this->assertInstanceOf(TabularExporterInterface::class, app(TabularExporterInterface::class));
        $this->assertInstanceOf(GeoIpResolverInterface::class, app(GeoIpResolverInterface::class));
        $this->assertInstanceOf(UserAgentParserInterface::class, app(UserAgentParserInterface::class));
    }

    public function test_data_encrypter_extends_laravel_encrypter_with_blind_index(): void
    {
        $enc = new DataEncrypter('base64:' . base64_encode(str_repeat('a', 32)));
        $cipher = $enc->encryptString('vip@example.test');

        $this->assertInstanceOf(Encrypter::class, $enc);
        $this->assertNotSame('vip@example.test', $cipher);
        $this->assertSame('vip@example.test', $enc->decryptString($cipher));
        $this->assertSame(
            $enc->blindIndex('  VIP@Example.test ', 'email'),
            $enc->blindIndex('vip@example.test', 'email')
        );
    }

    public function test_csv_sanitizer_and_exporter_adapter_neutralize_formulas(): void
    {
        $this->assertSame("'=CMD()", CsvSanitizer::sanitizeCell('=CMD()'));

        $exporter = new CsvExporterAdapter(app(CsvSanitizerInterface::class));
        $response = $exporter->streamCsv('test.csv', ['Name', 'Formula'], [
            ['Alice', '=1+1'],
        ]);

        ob_start();
        $response->sendContent();
        $csv = (string) ob_get_clean();

        $this->assertStringContainsString('Name,Formula', $csv);
        $this->assertStringContainsString("Alice,'=1+1", $csv);
    }

    public function test_ua_and_geoip_adapters_fall_back_safely(): void
    {
        $uaParser = new UaDetectorAdapter();
        $parsed = $uaParser->parse('Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) Chrome/130.0');
        $this->assertSame(['Desktop', 'macOS', 'Chrome'], $parsed);

        $geoIp = new GeoIpResolverAdapter('/nonexistent/GeoLite2-City.mmdb');
        $this->assertNull($geoIp->resolve('127.0.0.1'));
    }
}
