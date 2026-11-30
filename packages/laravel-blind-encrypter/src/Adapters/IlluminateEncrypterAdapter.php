<?php

namespace DevlupSoft\BlindEncrypter\Adapters;

use DevlupSoft\BlindEncrypter\Contracts\DataEncrypterInterface;
use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Str;
use RuntimeException;

/**
 * Extends Illuminate\Encryption\Encrypter to add key rotation,
 * JSON array helpers, and HMAC-SHA256 blind-index hashing.
 */
class IlluminateEncrypterAdapter extends Encrypter implements DataEncrypterInterface
{
    private Encrypter $encrypterWithPrevious;

    private string $blindIndexKey;

    public function __construct(
        ?string $key = null,
        array $previousKeys = [],
        ?string $blindIndexKey = null,
        ?string $cipher = null,
        ?string $blindIndexPrefix = null,
    ) {
        $resolvedCipher = $cipher ?: (string) config('security.cipher', config('app.cipher', 'aes-256-cbc'));

        $rawKey = $key ?? (string) (config('security.data_encryption_key') ?: config('app.key'));
        if ($rawKey === '') {
            throw new RuntimeException('No DATA_ENCRYPTION_KEY or APP_KEY configured for data encryption.');
        }

        $parsedPrimary = $this->parseKey($rawKey);
        parent::__construct($parsedPrimary, $resolvedCipher);

        $rawPrev = $previousKeys ?: (array) config('security.data_encryption_previous_keys', []);
        if (empty($rawPrev) && ! config('security.data_encryption_key')) {
            $rawPrev = (array) config('app.previous_keys', []);
        }

        $parsedPrevious = array_map(fn (string $k) => $this->parseKey($k), array_filter($rawPrev));

        $this->encrypterWithPrevious = (new Encrypter($parsedPrimary, $resolvedCipher))
            ->previousKeys($parsedPrevious);

        $prefix = $blindIndexPrefix ?? (string) config('security.blind_index_prefix', 'blind-index:');
        $rawBlindKey = $blindIndexKey ?? (string) config('security.blind_index_key', '');
        $this->blindIndexKey = $rawBlindKey !== ''
            ? $this->parseKey($rawBlindKey, allowArbitraryLength: true)
            : hash('sha256', $prefix . $parsedPrimary, true);
    }

    public function encryptString(#[\SensitiveParameter] $value): ?string
    {
        if ($value === null || $value === '') {
            return $value;
        }

        return parent::encryptString((string) $value);
    }

    public function decryptString(#[\SensitiveParameter] $payload): ?string
    {
        if ($payload === null || $payload === '') {
            return $payload;
        }

        $stringPayload = (string) $payload;
        if (! $this->isEncryptedPayload($stringPayload)) {
            return $stringPayload;
        }

        try {
            return $this->encrypterWithPrevious->decryptString($stringPayload);
        } catch (DecryptException) {
            return $stringPayload;
        }
    }

    public function encryptArray(?array $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $json = json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_THROW_ON_ERROR);

        return $this->encryptString($json);
    }

    public function decryptArray(?string $value): ?array
    {
        if ($value === null || $value === '') {
            return null;
        }

        $plain = $this->decryptString($value);
        if ($plain === null || $plain === '') {
            return null;
        }

        $decoded = json_decode($plain, true);

        return is_array($decoded) ? $decoded : null;
    }

    public function blindIndex(?string $value, string $type = 'default'): ?string
    {
        if ($value === null) {
            return null;
        }

        $normalized = $this->normalizeForBlindIndex($value, $type);
        if ($normalized === '') {
            return null;
        }

        return hash_hmac('sha256', "{$type}:{$normalized}", $this->blindIndexKey);
    }

    public function isEncryptedPayload(string $value): bool
    {
        $decoded = base64_decode($value, true);
        if ($decoded === false || $decoded === '') {
            return false;
        }

        $json = json_decode($decoded, true);

        return is_array($json)
            && isset($json['iv'], $json['value'])
            && is_string($json['iv'])
            && is_string($json['value'])
            && (isset($json['mac']) || isset($json['tag']));
    }

    public function needsReEncryption(?string $value): bool
    {
        if ($value === null || $value === '') {
            return false;
        }

        if (! $this->isEncryptedPayload($value)) {
            return true;
        }

        try {
            parent::decryptString($value);

            return false;
        } catch (DecryptException) {
            try {
                $this->encrypterWithPrevious->decryptString($value);

                return true;
            } catch (DecryptException) {
                return false;
            }
        }
    }

    public function normalizeForBlindIndex(string $value, string $type): string
    {
        $trimmed = trim($value);
        if ($trimmed === '') {
            return '';
        }

        return match ($type) {
            'email' => mb_strtolower($trimmed, 'UTF-8'),
            'phone' => $this->normalizePhone($trimmed),
            'phone_tail' => $this->normalizePhoneTail($trimmed),
            'token' => $trimmed,
            default => mb_strtolower($trimmed, 'UTF-8'),
        };
    }

    private function normalizePhone(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';

        return $digits !== '' ? $digits : mb_strtolower(trim($phone), 'UTF-8');
    }

    private function normalizePhoneTail(string $phone): string
    {
        $digits = preg_replace('/\D+/', '', $phone) ?? '';
        if ($digits === '') {
            return '';
        }

        return strlen($digits) >= 10 ? substr($digits, -10) : $digits;
    }

    private function parseKey(string $key, bool $allowArbitraryLength = false): string
    {
        if (Str::startsWith($key, 'base64:')) {
            $decoded = base64_decode(Str::after($key, 'base64:'), true);
            if ($decoded === false) {
                throw new RuntimeException('Invalid base64 encryption key.');
            }

            return $decoded;
        }

        if (! $allowArbitraryLength && strlen($key) !== 32) {
            return hash('sha256', $key, true);
        }

        return $key;
    }
}
