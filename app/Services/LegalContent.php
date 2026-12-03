<?php

namespace App\Services;

use HTMLPurifier;
use HTMLPurifier_Config;

/**
 * Cleans HTML written in the admin rich-text editor (blogs, terms, privacy)
 * before it is saved, so only safe formatting tags are kept
 * (no scripts, event handlers or iframes).
 */
class LegalContent
{
    public static function clean(?string $html): string
    {
        $config = HTMLPurifier_Config::createDefault();
        $config->set('Cache.SerializerPath', self::cachePath());
        $config->set('HTML.Allowed', implode(',', [
            'h2[id]', 'h3[id]', 'h4', 'p', 'br', 'hr', 'strong', 'b', 'em', 'i', 'u', 's', 'sub', 'sup', 'small',
            'ul', 'ol', 'li', 'blockquote', 'a[href|title|target|rel]', 'img[src|alt|width|height]',
            'table', 'thead', 'tbody', 'tr', 'th[colspan|rowspan]', 'td[colspan|rowspan]',
            'span', 'code', 'pre',
        ]));
        $config->set('Attr.AllowedFrameTargets', ['_blank']);
        $config->set('Attr.EnableID', true);
        $config->set('URI.AllowedSchemes', ['http' => true, 'https' => true, 'mailto' => true, 'tel' => true]);
        $config->set('AutoFormat.RemoveEmpty', true);

        return trim((new HTMLPurifier($config))->purify((string) $html));
    }

    /** Content is cleaned when saved; this only guards against rows inserted outside the panel. */
    public static function forDisplay(?string $html): string
    {
        return self::clean($html);
    }

    private static function cachePath(): string
    {
        $path = storage_path('framework/cache/htmlpurifier');
        if (!is_dir($path)) {
            @mkdir($path, 0775, true);
        }

        return $path;
    }
}
