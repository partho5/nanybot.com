# Docs section: one docs site per product

Status key: `[ ]` todo · `[x]` done. Each **Part** is one subagent run. Run the parts in order (1 → 9);
each part lists what it depends on. A subagent does only its own part, ticks its boxes here, and
reports what changed, what it verified, and anything it skipped.

---

## Shared context (every subagent reads this first)

### Goal
Public product documentation, written by admins in the existing admin panel.
- `/docs`: hub listing the products.
- `/docs/{product}`: that product's docs home.
- `/docs/{product}/search?q=`: search within that product.
- `/docs/{product}/{page}`: one page; `#heading` for sections inside it.
- Products today: **Nany Social** (`nany-social`) and **AI Laptop Solver** (`ai-laptop-solver`). Products are
  database rows managed in the admin, never hard-coded. "Laptop Care" is a dead name: never use it.

### Decisions (fixed: don't revisit)
- Hierarchy: **product → category → page**. Nothing nests deeper; a page's own h2/h3 are the third level.
- **Admins only** create and edit docs (admin panel → Docs). Authors see nothing, and the server returns 403 to them.
- Page slugs are unique **within a product** (`/docs/nany-social/installation` and
  `/docs/ai-laptop-solver/installation` can both exist). Reserved page slug: `search`.
- Each product has its own sidebar, search, Previous/Next and optional version label.
- Shared topics are not our concern; the owner adds cross-links by hand.
- Public layout = the mockup now in `resources/views/docs/show.blade.php` (dark left sidebar, sticky header
  with search and theme toggle, 3xl content column). The docs page does **not** use the site header.
- Colours are the mockup's (`brand` #0088cc) in `resources/css/docs.css`. Font: the system font stack (Inter and Google Fonts were dropped in Part 8 to keep pages light). They are separate from
  blog.css; don't mix the two.

### Conventions and pitfalls
- **Two route groups.** `routes/blog.php` runs in the `public` middleware group: no session, CSRF or auth,
  and responses are written to `public/page-cache` (`App\Services\Blog\PageCache`, served by nginx). Never
  read the user there. Anything needing auth (admin, previews) goes in `routes/web.php` under
  `auth` + `verified` + `admin`.
- **Page cache.** Any change to docs data must flush it. Copy how `ArticleObserver` /
  `FlushPageCacheObserver` do it (registered in `AppServiceProvider::boot`). Clearing by hand:
  `php artisan blog:cache-clear`.
- **CSS budget.** `resources/css/docs.css` is inlined via `App\Support\InlineAssets::css()`, with a 60 KB budget.
  Keep it lean, and add `@source` lines for any new view directories.
- **Write path.** Content always goes through `App\Services\Blog\ContentProcessor::process()` (sanitising,
  heading ids, TOC, code highlighting, YouTube, tables). Never render raw editor HTML.
- **Images.** `App\Services\Blog\ImageCleaner` deletes Cloudinary images nothing references. Docs pages
  **must** count as references, or publishing an article could delete an image a doc uses.
- **Tests.** PHPUnit feature tests on Postgres (`nanybot_test`) with `RefreshDatabase` and `$this->withoutVite()`.
  For style, copy `tests/Feature/Blog/*`.
- **Checks before reporting done:** `php artisan test`, `vendor/bin/pint --dirty`, and for front-end work
  `npm run lint:check`, `npm run types:check`, `npm run build`.
- **Front end.** The admin is Inertia + React + TS + shadcn (`resources/js`). Wayfinder generates route helpers
  (`@/routes/...`) at build time, or run `php artisan wayfinder:generate`.
- **Global rules.** Write a short to-do list before coding, do only what the part says, and add any extra
  work to this file first rather than improvising it.

---

## Part 1: Data layer and write service
Depends on: nothing.

- [x] Migration `doc_products`: `name`, `slug` (unique), `description` (string 300, nullable), `intro`
      (string 500, nullable: the product docs home lead), `version` (string 40, nullable), `is_visible`
      (bool, default false), `position` (uint), timestamps.
- [x] Migration `doc_categories`: `doc_product_id` (FK, **restrictOnDelete**), `name`, `slug`, `description`
      (string 300, nullable), `position`, timestamps; unique `(doc_product_id, slug)`.
- [x] Migration `doc_pages`:
      - **Links:** `doc_product_id` (FK, restrict) and `doc_category_id` (FK, restrict).
        Keep the product id on pages, denormalised, so the unique key and lookups stay simple. The writer keeps it in step with the category.
      - **Content:** `title`, `slug`, `lead` (string 300, nullable), `meta_description` (200, nullable),
        `body` (longText), `body_html` (longText), `toc` (json), `word_count`.
      - **Status:** `status` (draft|published), `show_on_home` (bool), `position`.
      - **Tracking:** `updated_by` (FK users, nullOnDelete), `published_at` (nullable), timestamps.
      - **Keys and search:** unique `(doc_product_id, slug)`; index `(doc_product_id, status)`;
        a generated `search_vector` tsvector plus GIN index, copied from the articles migration.
- [x] Enum `App\Enums\DocPageStatus` (Draft, Published).
- [x] Models `DocProduct`, `DocCategory`, `DocPage` with relations (product→categories→pages, product→pages,
      page→category/product/editor), `scopePublished`, `scopeVisible` (product), `url()` helpers
      (`route('docs.product', …)`, `route('docs.page', [$product, $page])`), and `getRouteKeyName()` = `slug`.
- [x] Factories for all three, with states `visible()` and `published()`.
- [x] `App\Services\Docs\DocPageWriter` (mirror `ArticleWriter`):
      - **Body:** process it with `ContentProcessor`. Store `body_html`, `toc` and `word_count`, and fill `lead` from the first paragraph if empty.
      - **Slug:** make it unique per product and skip reserved `search`.
      - **Status fields:** set `doc_product_id` from the category, `published_at` on first publish, and `updated_by`.
      - **Images:** purge dropped body images and session-uploaded images via `ImageCleaner::purgeUnused`.
      - **Preview:** a `preview()` method that fills the model without saving (used by Part 4's unsaved preview).
- [x] Move `Article::displayBodyHtml()`'s decoration (code-block wrapper and heading `#` anchors) into a shared helper,
      e.g. `App\Support\BodyHtml::decorate(string $html)`. Article keeps calling it; `DocPage::displayBodyHtml()` uses it too.
- [x] Observers: any save or delete of product, category or page flushes `PageCache`. Deleting a page purges its body images
      (copy `ArticleObserver`).
- [x] `ImageCleaner`: `isReferenced()` also checks `doc_pages.body` and `body_html`. Add `docPagesUsing($publicId)`.
- [x] Tests:
      - **Slugs:** unique per product (the same slug is fine in two products) and the reserved slug.
      - **Status fields:** product id follows the category, and `published_at` is stamped once.
      - **Images:** an image used only by a doc page is **not** purged.
      - **Cache:** flushed on save.

Hint: write slug logic like `ArticleWriter::uniqueSlug`, scoped with `where('doc_product_id', …)`.

---

## Part 2: Public site (Blade)
Depends on: Part 1.

- [x] Routes in `routes/blog.php`, in this order:
      `docs` → hub; `docs/{product:slug}` → product home; `docs/{product:slug}/search` (throttle 60,1);
      `docs/{product:slug}/{page:slug}` → page, with scoped binding (`->scopeBindings()`, page belongs to product).
      Delete the demo `Route::view('docs', …)`.
- [x] `App\Http\Controllers\Docs\DocsController`:
      - **404s:** hidden product, draft page.
      - **Sidebar data:** one query, the product's categories with published pages ordered by `position`.
      - **Previous/Next:** across the flattened sidebar order.
- [x] Blade component `x-docs.layout`, built from the current demo `resources/views/docs/show.blade.php`.
      Keep its sidebar, header, theme toggle and mobile menu. Add:
      - **SEO head:** reuse the `App\Support\Seo` object. Model the meta and JSON-LD block on
        `components/public/layout.blade.php`.
      - **Sidebar:** nanybot logo + product name; a product switcher (links to the other visible products and `/docs`);
        groups from the database, the current page marked `active` + `aria-current="page"` server-side, its group open;
        the version label from the product (hidden when null).
      - **Header search:** a real GET form to `/docs/{product}/search`. Typing still filters the sidebar live, Enter submits.
        Ctrl/⌘K focuses it.
- [x] Views:
      - **Hub** (`/docs`): product cards (name, description, link).
      - **Product home:**
        - **Top:** intro and a big search box.
        - **Start here:** up to 4 `show_on_home` pages.
        - **Categories:** one card per category with its description and first 5 pages; the rest go in a
          `<details>` "View all N".
        - **Recently updated:** 5 pages.
        - **Footer:** a "Still need help?" link to `route('contact')`.
      - **Page:**
        - **Top:** breadcrumbs (Docs / Product / Category / Page), title, lead.
        - **On this page:** a right rail at `xl` from `toc`; below `xl`, a `<details>` when the TOC has ≥ 3 entries.
        - **Body:** `displayBodyHtml()` inside `.docs-prose`.
        - **Footer:** "Last updated {date}", then Previous/Next.
      - **Search results:** title, category and snippet (`ts_headline` or plain excerpt); scoped to the product.
- [x] SEO:
      - **Titles:** `"{Page} · {Product} Docs"`.
      - **Meta description:** `meta_description` → `lead` → body text.
      - **JSON-LD:** canonical; `Schema::breadcrumbs`; a TechArticle or WebPage node.
      - **Search page:** noindex.
- [x] Admin previews, as routes in `routes/web.php` under admin. Copy `BlogController::preview` / `previewUnsaved`:
      a saved preview `GET admin/docs/pages/{page}/preview` and an unsaved one `POST admin/docs/pages/preview`
      (rendered via `DocPageWriter::preview`). Both send `no-store` + `noindex`, with a "Preview" bar and a "Back to editor" link.
- [x] Tests:
      - **Responses:** hub, product home, page 200; hidden product, draft page and wrong-product slug 404.
      - **Rendered content:** sidebar order, Previous/Next, breadcrumbs.
      - **Search:** scoped to the product.
      - **Previews:** forbidden for authors.

Hint: copy `BlogController::search` for the tsvector query.

---

## Part 3: Admin back end
Depends on: Parts 1–2.

- [x] Routes in `routes/web.php`, inside the existing `admin` middleware group (admins only), named `admin.docs.*`:
      - **Index:** `GET admin/docs?product=`.
      - **Products:** store, update, destroy, reorder.
      - **Categories:** store, update, destroy, reorder.
      - **Pages:** index (via `docs` index), create, store, edit, update, destroy, reorder; autosave store/update (drafts only).
- [x] Controllers in `App\Http\Controllers\Admin\Docs\`, with form requests in `App\Http\Requests\Admin\Docs\`.
      - **Validation:** slug format and reserved words; a category must belong to the chosen product.
      - **Deletes:** blocked with a friendly flash message when not empty (product with categories, category with pages).
- [x] Reorder endpoints take an ordered list of ids (scoped to the parent) and rewrite `position`
      in one transaction.
- [x] Inertia props for `admin/docs/index`:
      - **Lists:** products; the selected product with its categories and their pages (id, title, slug, status, updated_at,
        public_url when visible+published, preview_url, edit_url).
      - **Page form:** product/category options for the form.
- [x] Files usage: `MediaController::usageOf` also returns doc pages that use the asset (title + edit URL).
- [x] Extra (added before coding): `DocPageObserver` flushes the page cache only when the page is published now or was
      published before (`getOriginal('status')`); a delete flushes only if it was published. Draft-only saves (autosave)
      no longer flush the whole site cache. Update the Part 1 cache test and add a test for a draft-only save.
- [x] Extra (added before coding): page slug `search` fails validation with a clear message in `SaveDocPageRequest`
      (the writer's silent rename stays as a safety net).
- [x] Extra (added before coding): `Files` delete (`MediaController::destroy`) is also blocked while a doc page uses the
      file, same as for articles. Otherwise deleting it would remove a Cloudinary image that a doc page still shows.

- [x] Tests:
      - **Access:** an author gets 403 on every docs admin route; a guest is redirected to login.
      - **CRUD:** product, category and page.
      - **Behaviour:** reorder, and blocked deletes.
      - **Autosave:** only for drafts (409 otherwise).
      - **Validation:** slug per product.

Hint: copy `ArticleController` for autosave (`autosaveStore` / `autosaveUpdate` / `autosaved()`), and
`CategoryController` / `taxonomy-manager` for inline CRUD.

---

## Part 4: Admin front end (React)
Depends on: Part 3.

- [x] Sidebar (`resources/js/components/app-sidebar.tsx`): admins get a **Docs** item (lucide `BookOpen`);
      the footer gets **View docs** (→ `/docs`) next to "View blog".
- [x] `pages/admin/docs/index.tsx`:
      - **Top:** a product switcher (tabs or select) plus **Products** management (add/edit dialog:
        name, slug, description, intro, version, visible).
      - **Body:** the selected product's categories, each with its pages, with add, rename and delete.
      - **Reordering:** up/down buttons for categories and for pages within a category. No dnd library is
        installed; don't add one without asking. Moving a page to another category happens in its form.
      - **Page rows:** title, status badge, updated date, and Edit / View / Preview actions.
- [x] `pages/admin/docs/pages/create.tsx`, `edit.tsx` and `components/docs/doc-page-form.tsx`:
      - **Fields:** title, slug, category (grouped by product), lead, `RichTextEditor`, status (draft/published),
        "Show on product docs home", meta description.
      - **Behaviour:** autosave drafts, Ctrl/⌘S, unsaved-changes guard, unsaved preview.
      - **Reuse, don't copy:** `article/title-field`, `article/slug-field`, `article/save-status`,
        `article/form-utils` (`slugify`, `openUnsavedPreview`), `lib/http` (`sendJson`, `errorMessage`).
        Follow the autosave and leave-guard logic in `components/article-form.tsx`. If it's cleanly extractable
        into a shared hook, extract it; if not, mirror it.
- [x] Types in `resources/js/types/docs.ts`.
- [x] Files page usage dialog lists doc pages too (`resources/js/pages/admin/files/*`).
- [ ] Checks: lint, types and build pass. Click through every screen in the browser (as an admin).

---

## Part 5: Reading features (docs.css + inline script)
Depends on: Part 2.

- [x] **Content styles:** `.docs-prose` styles in `resources/css/docs.css` for editor output (headings,
      paragraphs, lists, links, blockquote, hr, inline code, figure/figcaption, tables in `.table-wrap`, `pre`/`.code-block`
      with a language label, `hljs-*` tokens, callout and section blocks, `.h-anchor`).
      - **Source:** port from `resources/css/blog.css` (`.article-body` … end of file).
      - **Re-theme:** mockup look (zinc greys, `brand` blue, rounded-xl media), with dark mode via the `.dark` class,
        not `prefers-color-scheme`.
      - **Spacing:** spacing and heading sizes match the mockup: h2 = text-2xl/semibold, `mt-12 sm:mt-16`.
- [x] **Responsive embeds:** `.yt-embed` at 16:9, full width; `<video>` at full width.
- [x] **Image zoom:** clicking a content image (not one inside a link) opens a `<dialog>` lightbox.
      - **Close:** Esc, a backdrop click or a close button.
      - **Image:** use the largest available src.
      - **Behaviour:** no library, focus is returned on close, and the page doesn't scroll behind it.
- [x] **Back to top:** a fixed button that appears after ~1.5 screens of scrolling and hides near the top.
- [x] **Reading position:**
      - **Saving:** store `scrollY` per path in `sessionStorage` (wrap in try/catch).
      - **Restoring:** only when the URL has no hash and the navigation isn't back/forward (the browser
        handles those).
      - **Sidebar:** also remember the sidebar's `scrollTop`; on first visit scroll the active link into view.
- [x] **Smooth sidebar expand/collapse:** category groups open and close with a height transition instead of
      snapping. The demo currently toggles `hidden` on `.group-list`. Hints:
      - **Animation:** wrap the list and animate `grid-template-rows: 0fr ↔ 1fr` (the inner element gets
        `overflow: hidden; min-height: 0`), ~200 ms ease. The chevron rotation already transitions; keep it in step.
      - **Accessibility:** a collapsed list must not be focusable or read out. Set `inert` (or `visibility: hidden`
        after the transition) when closed, and keep `aria-expanded` on the button.
      - **First load:** the active page's group renders open server-side with no animation (add a transition-enabling
        class only after first paint).
      - **Live filter:** while typing in the sidebar filter, groups open and close the same way; when the filter is
        cleared, restore what the user had.
      - **Reduced motion:** with `prefers-reduced-motion`, no transition.
- [x] **Scroll spy:** highlight the current heading in "On this page". Keep smooth scrolling, with header offset
      and `prefers-reduced-motion` respected.
- [x] Keep all JS in one small deferred inline script in the layout. Make sure the inlined CSS stays under 60 KB
      (check the built `docs-*.css` size).
- [ ] Check in the browser: light and dark, 360 px and desktop, a long page, video, image zoom, back to top.

---

## Part 6: Discovery
Depends on: Part 2.

- [x] `SitemapController`: the hub, each visible product home, and each published page of a visible product
      (lastmod = updated_at).
- [x] `LlmsTxtController`: a "Documentation" section, per product (name, URL) with its pages (title, URL, lead).
- [x] Tests for both: hidden products and drafts must not appear.

---

## Part 7: Cleanup and final check
Depends on: all.

- [x] Delete the demo files `resources/views/docs/show.blade.php` and `resources/views/components/docs/topic.blade.php`
      once Part 2's views replace them, and remove dead CSS from them.
- [x] Optional local-only seeder `DocsDemoSeeder`: both products with 2 categories and 3–4 short pages each, for
      checking the UI. Never run it in production.
- [x] Keyboard focus fixes in the layout's inline script (`components/docs/layout.blade.php`):
      - **Collapsed group:** when a sidebar group closes (click or live filter) while focus is inside its list, move focus
        to that group's toggle button before setting `inert`.
      - **Back to top:** after the button scrolls the page up, move focus to `<main>` (`tabindex="-1"`) so focus is not lost
        when the button hides.
- [x] Full run: `php artisan test`, `vendor/bin/pint --test`, `npm run lint:check`, `npm run types:check`, `npm run build`.
      Known and left alone (pre-existing, not docs): `lint:check` fails on the import order in `resources/js/pages/settings/profile.tsx`;
      `format:check` flags `resources/css/landing.css`, `youtube-block.tsx`, `callout-extension.ts`, `section-block-extension.ts`, `youtube-extension.ts`.
- [ ] Browser walkthrough as an admin:
      1. Create a product, a category and a page with an image, a video and code.
      2. Publish it, then check `/docs/{product}/{page}`, the sidebar, breadcrumbs, Previous/Next, search, zoom,
         back to top and reading position.
      3. Hide the product and confirm a 404.
      4. Log in as an author and confirm there's no Docs menu and docs admin URLs return 403.
- [x] Clear the page cache (`php artisan blog:cache-clear`).

---

## Part 8: SEO and LLM access (back end + public)
Depends on: Parts 1–7.

Goal: search engines and LLMs learn what each product does and how to use it. Content first, markup minimal,
pages light. Out of scope (decided, don't add): FAQ storage / `FAQPage`, `og:type=article`, social image cards, `theme-color`, HowTo, QAPage.

- [x] **Product facts.** New migration adding to `doc_products`: `website_url` (string 255, nullable),
      `application_category` (string 60, nullable), `operating_system` (string 120, nullable). Add them to
      `$fillable` and the factory.
      - **Category list:** an enum `App\Enums\SoftwareCategory` (string-backed) with schema.org/Google values:
        BusinessApplication, CommunicationApplication, DesignApplication, DesktopEnhancementApplication,
        DeveloperApplication, EducationalApplication, EntertainmentApplication, FinanceApplication, GameApplication,
        HealthApplication, HomeApplication, LifestyleApplication, MultimediaApplication, ReferenceApplication,
        SecurityApplication, SocialNetworkingApplication, UtilitiesApplication. Each case has a readable `label()`.
      - **Validation** (product store/update requests): `website_url` is either a path starting with `/` or an
        `http(s)` URL; `application_category` must be an enum value; `operating_system` max 120. All optional.
      - **Admin props:** products in `admin/docs/index` include the three fields, plus a `softwareCategories` prop
        (`[{value, label}]`) for Part 9's select. Update `resources/js/types/docs.ts` types only (no UI here).
- [x] **Structured data** (`DocsController`; put builders in `App\Support\Schema` if that keeps the controller lean):
      - **Product docs home:** a `SoftwareApplication` node, `@id` = `{productUrl}#software`, with name, description,
        `url` (website_url made absolute with `url()`; omitted when empty), `applicationCategory`, `operatingSystem`,
        `publisher` → `#organization`. Empty fields are left out.
        The existing `CollectionPage` gets `about` → `#software` and `mainEntity` = an `ItemList` of the product's
        published pages in sidebar order (position, name, url).
      - **Docs page:** `TechArticle` gets `about` = `{"@type":"SoftwareApplication","@id":"{productUrl}#software","name":…}`
        and `wordCount`. Keep `BreadcrumbList`.
      - **Hub:** unchanged.
- [x] **Description:** `DocsController::limit()` cuts at a word boundary (no half words), still ≤ 160 chars with `…`.
- [x] **Markdown version of each page:** `GET /docs/{product}/{page}.md` → `text/markdown`, same approach, headers
      and caching as `Blog\BlogController::markdown` (reuse its HTML→Markdown code; extract a shared helper if
      it's cleanly extractable). Content: `# {title}`, a line `Product: {product name} · {product docs URL}`,
      the lead, then the body. 404 for hidden products and drafts. Register the route before the page route.
      The page `<head>` gets `<link rel="alternate" type="text/markdown" …>` like the blog (`$seo->links`).
- [x] **`llms-full.txt` per product:** `GET /docs/{product}/llms-full.txt` → `text/plain` (UTF-8): `# {product} Docs`,
      the description/intro, then every published page in sidebar order as `## {title}`, `Source: {page URL}`,
      the lead and the body in Markdown. 404 for hidden products. Register before the page route.
- [x] **`llms.txt`:** the Documentation section links each page's `.md` URL (not the HTML), and each product lists its
      `llms-full.txt`.
- [x] **Light pages:** remove the Google Fonts `<link>`s from `components/docs/layout.blade.php`; set `--font-sans` in
      `docs.css` to a system stack (`system-ui, -apple-system, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif`).
- [x] **Page cache:** make sure the new `.md` and `llms-full.txt` responses are flushed with the rest when docs data
      changes (check how `PageCache` stores blog `.md`).
- [x] Tests:
      - **Markdown:** `.md` 200 with title, product line and body; 404 for draft, hidden product and wrong product.
      - **llms-full.txt:** published pages in order; drafts and hidden products excluded.
      - **llms.txt:** links `.md` URLs and the per-product `llms-full.txt`.
      - **JSON-LD:** product home has `SoftwareApplication` with the set fields and omits empty ones; page
        `TechArticle` has `about` → `#software` and `wordCount`.
      - **Description:** cut at a word boundary.
      - **Validation:** bad `website_url` and unknown category rejected; all three optional.
      - **Head:** docs pages have the markdown alternate link and no Google Fonts.
- [x] Extra (added before coding): shared HTML-to-Markdown helper `App\Support\Markdown::fromHtml()`, used by
      `BlogController::markdown` and the docs `.md` / `llms-full.txt` output (extracted, behaviour unchanged).
- [x] Extra (added before coding): `App\Services\Docs\DocMarkdown` builds one page's Markdown (title, product line, lead,
      body) so the `.md` route and `llms-full.txt` share it. The markdown alternate link is only added to real
      (non-preview) page renders.
- [x] Checks: `php artisan test`, `vendor/bin/pint --dirty`, `npm run types:check`, `npm run build` (CSS budget).

---

## Part 9: Admin front end for SEO fields and page template
Depends on: Part 8.

- [x] **Product dialog** (`pages/admin/docs/index.tsx`): add **Product website** (text; hint "e.g. /ai-laptop-solver/
      or https://…"), **Software category** (select from `softwareCategories`, with an empty "None" option) and
      **Operating system** (text; hint "e.g. Windows 10, Windows 11"). All optional; show server validation errors.
- [x] **New page starter** (`components/docs/doc-page-form.tsx`, create mode only, only while the body is empty):
      the editor opens with this structure so every page follows the same simple order:
      `## Before you start` (empty paragraph), `## Steps` (an empty numbered list), `## Result` (empty paragraph),
      `## Troubleshooting` (empty paragraph), `## Related pages` (empty paragraph). Editing an existing page never
      inserts it. Make sure autosave does not create a draft from the untouched starter alone (only real edits count).
- [x] **Writing hints:** the Lead field's help text says "One or two sentences: name the product and say what this
      page helps the reader do." The Title field's placeholder: "e.g. Export results to PDF".
- [x] Extra (added by orchestrator after Part 8 review): **no duplicate summary.** When the lead was auto-filled from
      the body (`DocPageWriter` fills an empty lead from the first paragraph), the page shows the same text twice, and
      so do the `.md` and `llms-full.txt`. Add one helper (e.g. `DocPage::leadIsSeparate(): bool`: false when the
      body's plain text, whitespace-normalised, starts with the lead minus any trailing `…`) and use it in
      `docs/page.blade.php` and `App\Services\Docs\DocMarkdown` so the lead is shown only when it adds something.
      Keep the lead as the meta description fallback. Tests: an auto-filled lead appears once on the page and in the
      `.md`; a hand-written lead appears in both.
- [x] Extra (added before coding): the starter must not leave a junk draft behind. A new page whose body is still only the
      starter counts as blank for autosave (a title alone does not create a draft), and a manual save of an untouched
      starter sends an empty body.
- [x] Extra (added before coding): `DocPage::leadIsSeparate()` checks the lead against every `<p>` of the body, not only
      the start of the text: `DocPageWriter` takes the first paragraph of 40+ characters, which can come after a heading.
- [x] Checks: `npm run lint:check`, `npm run types:check`, `npm run build`, `php artisan test`.
      Known pre-existing lint failure in `resources/js/pages/settings/profile.tsx`: leave it.
