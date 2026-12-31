<?php

namespace LikeABas\FilamentAiAgent\Support;

use Illuminate\Support\Str;

class ChatMarkdown
{
    public static function render(?string $content): string
    {
        return Str::markdown((string) $content, [
            'html_input' => 'strip',
            'allow_unsafe_links' => false,
        ]);
    }
}
