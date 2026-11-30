<?php

declare(strict_types=1);

namespace App\Modules\AiCopilot\Knowledge;

/**
 * HinglishDictionary
 *
 * Maps common Hindi and Hinglish CRM phrases to their English equivalents
 * before the IntentClassifierService processes them.
 */
final class HinglishDictionary
{
    private static array $map = [
        // Lead-related
        'naye leads'               => 'new leads',
        'nayi leads'               => 'new leads',
        'pending leads'            => 'pending leads',
        'lead dikhao'              => 'show leads',
        'leads dikhao'             => 'show leads',
        'mera lead'                => 'my leads',
        'mere leads'               => 'my leads',
        'lead ka status'           => 'lead status',
        'payment pending wale'     => 'payment pending leads',
        'converted leads'          => 'converted leads',
        'lead assign karo'         => 'assign lead',
        'lead bhejo'               => 'send lead',
        'kitne leads hain'         => 'how many leads',

        // Follow-up
        'follow up karo'           => 'create follow-up',
        'follow up dikhao'         => 'show follow-ups',
        'aaj ke follow up'         => 'today follow-ups',
        'overdue follow up'        => 'overdue follow-ups',
        'reminder set karo'        => 'create follow-up',

        // Tracking links
        'link banao'               => 'create tracking link',
        'tracking link banao'      => 'create tracking link',
        'campaign link banao'      => 'create tracking link',
        'link dikhao'              => 'show tracking links',

        // Analytics
        'performance dikhao'       => 'show analytics',
        'campaign ka performance'  => 'campaign performance',
        'conversion rate kya hai'  => 'what is conversion rate',
        'revenue dikhao'           => 'show revenue analytics',
        'best campaign'            => 'best performing campaign',

        // Navigation
        'dashboard pe jao'         => 'go to dashboard',
        'leads pe jao'             => 'go to leads',
        'settings pe jao'          => 'go to settings',
        'pipeline dikhao'          => 'show pipeline',

        // Actions
        'deal move karo'           => 'move deal to next stage',
        'deal close karo'          => 'close deal',
        'contact banao'            => 'create contact',
        'team member add karo'     => 'add team member',
        'sales rep add karo'       => 'add sales representative',

        // Questions
        'kaise kare'               => 'how to',
        'kya hai'                  => 'what is',
        'kahan hai'                => 'where is',
        'samjhao'                  => 'explain',
        'batao'                    => 'show me',
        'help chahiye'             => 'help',
        'mujhe help chahiye'       => 'I need help',
    ];

    public static function normalize(string $input): string
    {
        $lower = mb_strtolower(trim($input));

        // Sort longest phrases first so specific phrases match before substrings
        $map = self::$map;
        uksort($map, static fn(string $a, string $b): int => strlen($b) <=> strlen($a));

        return strtr($lower, $map);
    }

    public static function detectsHinglish(string $input): bool
    {
        $lower = mb_strtolower($input);
        $hinglishMarkers = ['karo', 'dikhao', 'banao', 'jao', 'pe', 'ke', 'mera', 'mere', 'naye', 'nayi', 'kaise', 'chahiye', 'batao'];

        foreach ($hinglishMarkers as $marker) {
            if (str_contains($lower, $marker)) {
                return true;
            }
        }

        return false;
    }
}
