<?php

namespace DevlupSoft\UaAdapter\Contracts;

interface UserAgentParserInterface
{
    /**
     * @return array{0: string, 1: string, 2: string}
     */
    public function parse(string $userAgent): array;
}
