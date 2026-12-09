<?php

namespace Modules\CORE\Support;

/**
 * Shared image conversions for every model that uses InteractsWithMedia.
 *
 * IMPORTANT: this trait deliberately does *not* declare
 * `registerMediaConversions()`. Spatie's `InteractsWithMedia` trait already
 * declares it, and when two traits supply the same method PHP raises a
 * fatal "has not been applied ... because of collision" error at class
 * declaration time — it is not an override.
 *
 * So each model declares `registerMediaConversions()` itself. A method
 * written on the class *does* take precedence over a trait method, with no
 * collision. That method then calls the helper below.
 *
 * Conversions are generated synchronously (`nonQueued`) because the admin
 * uploader shows the file as soon as the POST returns — a queued conversion
 * would 404 for the first few seconds.
 */
trait RegistersImageConversions
{
    /**
     * Register the conversions every image-bearing model shares.
     *
     * Called from the model's own `registerMediaConversions()`.
     */
    public function addStandardImageConversions(): void
    {
        if (! extension_loaded('gd') && ! extension_loaded('imagick')) {
            return;
        }

        $this->addMediaConversion('thumb')
            ->width(320)
            ->height(320)
            ->nonQueued();

        $this->addMediaConversion('preview')
            ->width(1280)
            ->height(720)
            ->nonQueued();
    }
}
