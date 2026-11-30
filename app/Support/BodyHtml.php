<?php

namespace App\Support;

/**
 * Render-time decoration of stored body_html, shared by articles and docs pages.
 * Stored HTML (feed, Markdown, search) stays untouched.
 */
class BodyHtml
{
    /**
     * Each highlighted code block (always `<pre><code class="hljs …">` from ContentProcessor) is wrapped
     * in a `.code-block` carrying its language, for the label and copy button. h2/h3 with ids also get a
     * `#` permalink, shown on hover/focus via CSS.
     */
    public static function decorate(string $html): string
    {
        $html = preg_replace_callback(
            '~<pre><code class="hljs(?: language-([a-z0-9_+-]+))?">.*?</code></pre>~is',
            fn ($m) => '<div class="code-block"'.(! empty($m[1]) ? ' data-lang="'.e(strtolower($m[1])).'"' : '').'>'.$m[0].'</div>',
            $html
        ) ?? $html;

        // Heading permalinks (ids are slugs set by ContentProcessor).
        return preg_replace_callback(
            '~<(h[23]) id="([a-z0-9-]+)">(.*?)</\1>~is',
            fn ($m) => "<{$m[1]} id=\"{$m[2]}\">{$m[3]} <a href=\"#{$m[2]}\" class=\"h-anchor\" aria-label=\"".e('Link to section: '.trim(html_entity_decode(strip_tags($m[3]), ENT_QUOTES | ENT_HTML5))).'">#</a></'.$m[1].'>',
            $html
        ) ?? $html;
    }
}
