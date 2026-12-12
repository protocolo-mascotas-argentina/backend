<?php

namespace App\Utils\Csp;

use Spatie\Csp\Directive;
use Spatie\Csp\Keyword;
use Spatie\Csp\Policy;
use Spatie\Csp\Preset;
use Spatie\Csp\Scheme;

/**
 * What the site needs beyond Basic and the third-party presets listed in config/csp.php:
 * Alpine's expression evaluator, our own CDNs and fonts, user photos from any host,
 * YouTube embeds and inline style attributes.
 */
class MisionMascotaPreset implements Preset
{
    public function configure(Policy $policy): void
    {
        $policy
            ->add(Directive::SCRIPT, [Keyword::UNSAFE_EVAL, Keyword::REPORT_SAMPLE])
            ->add([Directive::SCRIPT, Directive::STYLE], ['ajax.googleapis.com', 'unpkg.com'])
            ->add(Directive::STYLE, ['rsms.me', Keyword::REPORT_SAMPLE])
            ->add(Directive::STYLE_ATTR, Keyword::UNSAFE_INLINE)
            ->add(Directive::FONT, ['rsms.me', Scheme::DATA])
            ->add(Directive::IMG, [Scheme::DATA, Scheme::BLOB, Scheme::HTTPS])
            ->add(Directive::MEDIA, Scheme::BLOB)
            ->add(Directive::WORKER, Scheme::BLOB)
            ->add(Directive::FRAME, 'www.youtube-nocookie.com');
    }
}
