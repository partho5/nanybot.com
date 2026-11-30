<?php

namespace Tests\Feature\Docs;

use App\Models\DocCategory;
use App\Models\DocPage;
use App\Models\DocProduct;
use App\Services\Docs\DocPageWriter;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\ParsesHtml;
use Tests\TestCase;

/** The markup hooks the reading features (docs.css + the layout script) rely on, on a long, rich page. */
class DocsReadingHooksTest extends TestCase
{
    use ParsesHtml, RefreshDatabase;

    public function test_rich_page_renders_the_reading_hooks(): void
    {
        $this->withoutVite();

        $product = DocProduct::factory()->visible()->create(['slug' => 'nany-social', 'name' => 'Nany Social']);
        $category = DocCategory::factory()->create(['doc_product_id' => $product->id]);

        $body = <<<'HTML'
<h2>Setup</h2>
<p>Install the app, sign in and open the settings page to get started with your team.</p>
<p><img src="https://example.com/images/dashboard.png" alt="Dashboard" width="1200" height="675" data-caption="The dashboard"></p>
<h2>Configure</h2>
<p>Connect your accounts one by one from the integrations screen.</p>
<pre><code class="language-php">echo 'hello';</code></pre>
<h3>Advanced</h3>
<p>Advanced options are optional.</p>
<iframe src="https://www.youtube.com/watch?v=dQw4w9WgXcQ" title="Walkthrough"></iframe>
<div data-type="callout" data-variant="amber" data-label="Tip"><p>Use a strong password.</p></div>
<h2>Troubleshooting</h2>
<table><tr><th>Code</th><th>Meaning</th></tr><tr><td>1</td><td>Done</td></tr></table>
HTML;

        $page = app(DocPageWriter::class)->save(new DocPage, [
            'doc_category_id' => $category->id,
            'title' => 'Getting started',
            'body' => $body,
            'status' => 'published',
        ]);

        $html = $this->get(route('docs.page', [$product, $page]))->assertOk()->getContent();
        $xpath = $this->dom($html);
        $prose = "//div[contains(@class,'docs-prose')]";

        // Lightbox: one dialog in the layout, with a close button for the script to wire up.
        $this->assertSame(1, $xpath->query("//dialog[@id='lightbox'][contains(@class,'lightbox')]/button[contains(@class,'lightbox-close')]")->length);

        // Back to top: a hidden button the script reveals after scrolling.
        $this->assertSame(1, $xpath->query("//button[@id='toTop'][@hidden]")->length);

        // Content hooks: code block with its language, figure + caption, YouTube wrapper, table frame, callout.
        $this->assertSame(1, $xpath->query("{$prose}//div[contains(@class,'code-block')][@data-lang='php']/pre/code[contains(@class,'hljs')]")->length);
        $this->assertSame(1, $xpath->query("{$prose}//figure/img")->length);
        $this->assertSame(1, $xpath->query("{$prose}//figure/figcaption")->length);
        $this->assertSame(1, $xpath->query("{$prose}//div[contains(@class,'yt-embed')]/iframe")->length);
        $this->assertSame(1, $xpath->query("{$prose}//div[contains(@class,'table-wrap')]/table")->length);
        $this->assertSame(1, $xpath->query("{$prose}//div[@data-type='callout'][@data-variant='amber'][@data-label='Tip']")->length);

        // Heading permalinks for the content headings.
        $this->assertSame(1, $xpath->query("{$prose}//h2[@id='setup']/a[contains(@class,'h-anchor')]")->length);

        // "On this page": both lists (rail and <details>) link to headings that exist in the content.
        $this->assertSame(1, $xpath->query("//ol[@data-toc='rail']")->length);
        $this->assertSame(1, $xpath->query("//ol[@data-toc='list']")->length);
        $targets = [];
        foreach ($xpath->query("//*[@data-toc]//a[starts-with(@href,'#')]") as $a) {
            $targets[] = substr($a->getAttribute('href'), 1);
        }
        $this->assertSame(['setup', 'configure', 'advanced', 'troubleshooting'], array_values(array_unique($targets)));
        foreach (array_unique($targets) as $id) {
            $this->assertSame(1, $xpath->query("{$prose}//*[@id='{$id}']")->length, "TOC target #{$id} is missing from the content.");
        }

        // Sidebar groups: each list sits inside the animated panel.
        $this->assertSame(1, $xpath->query("//div[@data-group]/div[contains(@class,'group-panel')]/div[contains(@class,'group-inner')]/ul[contains(@class,'group-list')]")->length);
    }
}
