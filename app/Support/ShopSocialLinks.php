<?php

namespace App\Support;

class ShopSocialLinks
{
    /** @var array<string, string> platform key => admin label */
    public const PLATFORMS = [
        'facebook' => 'Facebook',
        'instagram' => 'Instagram',
        'twitter' => 'X (Twitter)',
        'tiktok' => 'TikTok',
        'youtube' => 'YouTube',
        'linkedin' => 'LinkedIn',
        'whatsapp' => 'WhatsApp',
    ];

    /**
     * @param  array<string, mixed>|null  $links
     * @return array<string, string>
     */
    public static function configured(?array $links): array
    {
        if ($links === null) {
            return [];
        }

        $configured = [];

        foreach (array_keys(self::PLATFORMS) as $platform) {
            $url = $links[$platform] ?? null;

            if (! is_string($url) || ! filled(trim($url))) {
                continue;
            }

            $configured[$platform] = self::normalizeUrl($url);
        }

        return $configured;
    }

    /**
     * @param  array<string, mixed>|null  $links
     * @return list<string>
     */
    public static function sameAs(?array $links): array
    {
        return array_values(self::configured($links));
    }

    public static function normalizeUrl(string $url): string
    {
        $url = trim($url);

        if (! preg_match('#^https?://#i', $url)) {
            $url = 'https://'.$url;
        }

        return $url;
    }
}
