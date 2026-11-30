<?php

namespace Tests\Feature\Blog;

use App\Services\Blog\ContentProcessor;
use App\Support\Markdown;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

class LinkButtonTest extends TestCase
{
    use ParsesHtml;

    private function process(string $html): string
    {
        return app(ContentProcessor::class)->process($html)->html;
    }

    public function test_link_button_survives_the_save_pipeline(): void
    {
        $html = $this->process('<p>Intro.</p><div data-type="link-button" data-variant="blue" data-align="center"><a href="https://example.com/links" target="_blank" rel="noopener noreferrer">Useful Links</a></div>');

        $div = '//div[@data-type="link-button"]';
        $this->assertSame('blue', $this->attr($html, $div, 'data-variant'));
        $this->assertSame('center', $this->attr($html, $div, 'data-align'));
        $this->assertSame('https://example.com/links', $this->attr($html, "$div/a", 'href'));
        $this->assertSame('_blank', $this->attr($html, "$div/a", 'target'));
        $this->assertSame('noopener noreferrer', $this->attr($html, "$div/a", 'rel'));
        $this->assertSame('Useful Links', trim($this->dom($html)->query("$div/a")->item(0)->textContent));
    }

    public function test_same_tab_button_gets_no_target_and_new_tab_always_gets_noreferrer(): void
    {
        $same = $this->process('<div data-type="link-button" data-variant="cyan" data-align="left"><a href="https://example.com/x">Go</a></div>');
        $this->assertNull($this->attr($same, '//a', 'target'));
        $this->assertNull($this->attr($same, '//a', 'rel'));

        $tab = $this->process('<div data-type="link-button" data-variant="cyan" data-align="left"><a href="/docs/page" target="_blank">Go</a></div>');
        $this->assertSame('_blank', $this->attr($tab, '//a', 'target'));
        $this->assertSame('noopener noreferrer', $this->attr($tab, '//a', 'rel'));
    }

    public function test_javascript_href_is_stripped(): void
    {
        $html = $this->process('<div data-type="link-button" data-variant="red" data-align="left"><a href="javascript:alert(1)">Bad</a></div>');

        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertNull($this->attr($html, '//a', 'href'));
    }

    public function test_markdown_degrades_to_a_normal_link(): void
    {
        $html = $this->process('<div data-type="link-button" data-variant="cyan" data-align="left"><a href="https://example.com/x" target="_blank">Useful Links</a></div>');

        $this->assertStringContainsString('[Useful Links](https://example.com/x)', Markdown::fromHtml($html));
    }
}
