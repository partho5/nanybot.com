<?php

namespace App\Support;

use League\HTMLToMarkdown\HtmlConverter;

/** Plain-Markdown copies of processed article / docs HTML, for LLMs and readers who want raw text. */
class Markdown
{
    public static function fromHtml(?string $html): string
    {
        return (new HtmlConverter(['strip_tags' => true, 'header_style' => 'atx', 'remove_nodes' => 'iframe script style']))
            ->convert($html ?? '');
    }
}
