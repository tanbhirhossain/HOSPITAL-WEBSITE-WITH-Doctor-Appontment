<?php

namespace Modules\FRONTEND\Support;

/** Allow a small set of tags from the blog rich-text editor. */
class Html
{
    public const ALLOWED = '<p><br><strong><b><em><i><u><ul><ol><li><h2><h3><h4><a><blockquote><img><span>';

    public static function sanitize(?string $html): string
    {
        $html = trim((string) $html);

        if ($html === '') {
            return '';
        }

        $html = strip_tags($html, self::ALLOWED);
        $html = preg_replace('/\son\w+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;

        return $html;
    }

    public static function isRich(?string $html): bool
    {
        $html = (string) $html;

        return $html !== '' && $html !== strip_tags($html);
    }
}
