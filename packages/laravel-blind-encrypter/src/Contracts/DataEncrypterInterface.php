<?php

namespace DevlupSoft\BlindEncrypter\Contracts;

interface DataEncrypterInterface
{
    public function encryptString(#[\SensitiveParameter] mixed $value): ?string;

    public function decryptString(#[\SensitiveParameter] mixed $payload): ?string;

    /**
     * @param  array<mixed>|null  $value
     */
    public function encryptArray(?array $value): ?string;

    /**
     * @return array<mixed>|null
     */
    public function decryptArray(?string $value): ?array;

    public function blindIndex(?string $value, string $type = 'default'): ?string;

    public function isEncryptedPayload(string $value): bool;

    public function needsReEncryption(?string $value): bool;
}
