<?php

namespace App\Support\Security;

use DevlupSoft\BlindEncrypter\Adapters\IlluminateEncrypterAdapter;

/**
 * Backward-compatible CRM facade extending DevlupSoft\BlindEncrypter\Adapters\IlluminateEncrypterAdapter
 * (which extends Illuminate\Encryption\Encrypter).
 */
class DataEncrypter extends IlluminateEncrypterAdapter
{
    public function __construct(?string $key = null, array $previousKeys = [], ?string $blindIndexKey = null, ?string $cipher = null)
    {
        parent::__construct($key, $previousKeys, $blindIndexKey, $cipher, 'crm-blind-index:');
    }

    public static function instance(): self
    {
        return app(self::class);
    }
}
