<?php

namespace Modules\CORE\Support;

/**
 * The media-library collection names used across the modules.
 *
 * Models, admin controllers and the Vue uploader all have to agree on these
 * strings, and a typo in any one of them silently writes a file into a
 * collection nothing ever reads. Naming them here means the upload endpoint
 * can validate against this list instead of trusting whatever the browser
 * sends.
 */
final class MediaCollection
{
    /** The doctor's single profile photograph. */
    public const PHOTO = 'photo';

    /** Extra photographs on a doctor's profile page. */
    public const GALLERY = 'gallery';

    /** The card / banner image for a department or an article. */
    public const FEATURED = 'featured';

    /** Hero photograph on a public marketing page. */
    public const HERO = 'hero';

    /** Wide in-page banner (overview / environment). */
    public const BANNER = 'banner';

    /** Photograph beside a guidance / family section. */
    public const ASSISTANCE = 'assistance';

    /** Open Graph share image. */
    public const OG = 'og';

    /** Twitter card image. */
    public const TWITTER = 'twitter';

    /**
     * Holding area for files picked on a create form, which has no record
     * id to attach to yet. Keyed by a token the browser generates; the
     * token travels with the form and the media is moved onto the real
     * record when it is saved.
     */
    public const DRAFT = 'draft';

    /** The custom property carrying the draft token. */
    public const DRAFT_TOKEN = 'draft_token';

    /**
     * Collections that hold exactly one file. Uploading to one of these
     * replaces the previous file; the others accumulate.
     *
     * @var array<int, string>
     */
    public const SINGLE = [self::PHOTO, self::FEATURED, self::HERO, self::BANNER, self::ASSISTANCE, self::OG, self::TWITTER];

    /** @var array<int, string> */
    public const ALL = [self::PHOTO, self::GALLERY, self::FEATURED, self::HERO, self::BANNER, self::ASSISTANCE, self::OG, self::TWITTER, self::DRAFT];

    public static function isValid(string $collection): bool
    {
        return in_array($collection, self::ALL, true);
    }

    public static function isSingle(string $collection): bool
    {
        return in_array($collection, self::SINGLE, true);
    }
}
