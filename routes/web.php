<?php

use App\Http\Controllers\Admin\ApiKeyController;
use App\Http\Controllers\Admin\ArticleController;
use App\Http\Controllers\Admin\CategoryController;
use App\Http\Controllers\Admin\Docs\DocCategoryController;
use App\Http\Controllers\Admin\Docs\DocPageController;
use App\Http\Controllers\Admin\Docs\DocProductController;
use App\Http\Controllers\Admin\Docs\DocsAdminController;
use App\Http\Controllers\Admin\MediaController;
use App\Http\Controllers\Admin\TagController;
use App\Http\Controllers\Admin\UploadSignatureController;
use App\Http\Controllers\Admin\UserController;
use App\Http\Controllers\Admin\VisitorController;
use App\Http\Controllers\Blog\BlogController;
use App\Http\Controllers\Docs\DocsController;
use Illuminate\Support\Facades\Route;

// The public site (/, /blog, ...) lives in routes/blog.php.

Route::middleware(['auth', 'verified'])->group(function () {
    // Fortify's post-login home; the admin landing page is the article list.
    Route::get('dashboard', fn () => redirect()->route('admin.articles.index'))->name('dashboard');

    Route::get('admin', fn () => redirect()->route('admin.articles.index'));

    Route::prefix('admin')->name('admin.')->group(function () {
        Route::post('uploads/sign', UploadSignatureController::class)->middleware('throttle:60,1')->name('uploads.sign');

        // Articles: authors manage their own, admins everything (ArticlePolicy).
        Route::get('articles/tags', [ArticleController::class, 'tags'])->name('articles.tags');
        // Unsaved preview: POSTed from the editor into a new tab, never persisted or cached.
        Route::post('articles/preview', [BlogController::class, 'previewUnsaved'])->middleware('throttle:60,1')->name('articles.preview.unsaved');
        Route::get('articles/{article}/preview', [BlogController::class, 'preview'])->name('articles.preview');
        // Background autosave of drafts (JSON, no redirect).
        Route::post('articles/autosave', [ArticleController::class, 'autosaveStore'])->middleware('throttle:120,1')->name('articles.autosave.store');
        Route::put('articles/{article}/autosave', [ArticleController::class, 'autosaveUpdate'])->middleware('throttle:120,1')->name('articles.autosave.update');
        Route::resource('articles', ArticleController::class)->except('show');

        // Files library: everyone reuses every file; uploader or admin may edit/delete (MediaPolicy).
        Route::get('files', [MediaController::class, 'index'])->name('files.index');
        Route::get('files/browse', [MediaController::class, 'browse'])->name('files.browse');
        Route::post('files', [MediaController::class, 'store'])->middleware('throttle:120,1')->name('files.store');
        Route::get('files/{media}/usage', [MediaController::class, 'usage'])->name('files.usage');
        Route::patch('files/{media}', [MediaController::class, 'update'])->name('files.update');
        Route::delete('files/{media}', [MediaController::class, 'destroy'])->name('files.destroy');

        // Admins manage everyone; authors may edit only their own profile (checked in the controller).
        Route::resource('users', UserController::class)->only(['edit', 'update']);

        Route::middleware('admin')->group(function () {
            // Docs previews: saved (by id, since slugs are only unique per product) and unsaved (POSTed, never persisted).
            Route::get('docs/pages/{page:id}/preview', [DocsController::class, 'preview'])->name('docs.pages.preview');
            Route::post('docs/pages/preview', [DocsController::class, 'previewUnsaved'])->middleware('throttle:60,1')->name('docs.pages.preview.unsaved');

            // Docs admin. Everything is bound by id: slugs are unique per product only.
            // Static segments (create, reorder, autosave) never clash with {page:id}, which is numeric.
            Route::get('docs', [DocsAdminController::class, 'index'])->name('docs.index');

            Route::post('docs/products', [DocProductController::class, 'store'])->name('docs.products.store');
            Route::post('docs/products/reorder', [DocProductController::class, 'reorder'])->name('docs.products.reorder');
            Route::patch('docs/products/{product:id}', [DocProductController::class, 'update'])->whereNumber('product')->name('docs.products.update');
            Route::delete('docs/products/{product:id}', [DocProductController::class, 'destroy'])->whereNumber('product')->name('docs.products.destroy');

            Route::post('docs/categories', [DocCategoryController::class, 'store'])->name('docs.categories.store');
            Route::post('docs/categories/reorder', [DocCategoryController::class, 'reorder'])->name('docs.categories.reorder');
            Route::patch('docs/categories/{category:id}', [DocCategoryController::class, 'update'])->whereNumber('category')->name('docs.categories.update');
            Route::delete('docs/categories/{category:id}', [DocCategoryController::class, 'destroy'])->whereNumber('category')->name('docs.categories.destroy');

            Route::get('docs/pages/create', [DocPageController::class, 'create'])->name('docs.pages.create');
            Route::post('docs/pages', [DocPageController::class, 'store'])->name('docs.pages.store');
            Route::post('docs/pages/reorder', [DocPageController::class, 'reorder'])->name('docs.pages.reorder');
            Route::post('docs/pages/autosave', [DocPageController::class, 'autosaveStore'])->middleware('throttle:120,1')->name('docs.pages.autosave.store');
            Route::get('docs/pages/{page:id}/edit', [DocPageController::class, 'edit'])->whereNumber('page')->name('docs.pages.edit');
            Route::put('docs/pages/{page:id}', [DocPageController::class, 'update'])->whereNumber('page')->name('docs.pages.update');
            Route::delete('docs/pages/{page:id}', [DocPageController::class, 'destroy'])->whereNumber('page')->name('docs.pages.destroy');
            Route::put('docs/pages/{page:id}/autosave', [DocPageController::class, 'autosaveUpdate'])->whereNumber('page')->middleware('throttle:120,1')->name('docs.pages.autosave.update');

            Route::resource('categories', CategoryController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('tags', TagController::class)->only(['index', 'store', 'update', 'destroy']);
            Route::resource('users', UserController::class)->only(['index', 'store', 'destroy']);
            Route::get('visitors', [VisitorController::class, 'index'])->name('visitors.index');
            Route::resource('api-keys', ApiKeyController::class)->parameters(['api-keys' => 'apiKey'])->only(['index', 'store', 'destroy']);
        });
    });
});

require __DIR__.'/settings.php';
