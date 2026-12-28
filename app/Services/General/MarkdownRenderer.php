<?php

namespace App\Services\General;

use Illuminate\Support\HtmlString;
use Illuminate\Support\Str;

class MarkdownRenderer
{
    public function render(string $content): HtmlString
    {
        return new HtmlString(Str::markdown($content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
            'max_nesting_level' => 20,
        ]));
    }
}
