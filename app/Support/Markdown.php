<?php

namespace App\Support;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class Markdown
{
    /** Raw HTML in the text is escaped and unsafe links (javascript:, data:) are dropped. */
    public static function render(?string $text): HtmlString
    {
        if (blank($text)) {
            return new HtmlString('');
        }

        return new HtmlString(Str::markdown($text, [
            'html_input' => 'escape',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]));
    }
}
