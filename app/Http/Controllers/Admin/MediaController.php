<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\DocPage;
use App\Models\Media;
use App\Services\Blog\ImageCleaner;
use App\Services\Blog\MediaLibrary;
use App\Services\CloudinaryService;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Inertia\Inertia;
use Inertia\Response;

/**
 * The Files library. Every author sees every file (to reuse it); only the
 * uploader or an admin may change or delete one, and never while in use.
 */
class MediaController extends Controller
{
    private const PER_PAGE = 40;

    public const TYPES = ['all', 'images', 'documents', 'unused'];

    public function __construct(private ImageCleaner $usage) {}

    public function index(Request $request): Response
    {
        Gate::authorize('viewAny', Media::class);

        [$q, $type] = $this->filters($request);
        $page = $this->page($request, $q, $type);

        return Inertia::render('admin/files/index', [
            'files' => $page['data'],
            'pagination' => $page['meta'],
            'filters' => ['q' => $q, 'type' => $type],
        ]);
    }

    /** JSON list for the picker in the article editor (`?q=&type=&page=`). */
    public function browse(Request $request): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);

        [$q, $type] = $this->filters($request);

        return response()->json($this->page($request, $q, $type));
    }

    /** Record a browser upload. Cloudinary's signature proves the file is really ours. */
    public function store(Request $request, CloudinaryService $cloudinary, MediaLibrary $library): JsonResponse
    {
        Gate::authorize('create', Media::class);

        $data = $request->validate([
            'public_id' => ['required', 'string', 'max:255'],
            'version' => ['required'],
            'signature' => ['required', 'string', 'max:100'],
            'resource_type' => ['required', Rule::in(['image', 'raw', 'video'])],
            'secure_url' => ['required', 'url:https', 'max:2048'],
            'format' => ['nullable', 'string', 'max:16'],
            'original_filename' => ['nullable', 'string', 'max:255'],
            'bytes' => ['nullable', 'integer', 'min:0'],
            'width' => ['nullable', 'integer', 'min:0'],
            'height' => ['nullable', 'integer', 'min:0'],
        ]);

        $cloud = config('services.cloudinary.cloud_name');
        $ours = $cloud && str_starts_with($data['secure_url'], "https://res.cloudinary.com/{$cloud}/")
            && str_contains($data['secure_url'], $data['public_id']);

        abort_unless(
            $ours && $cloudinary->verifyUploadSignature($data['public_id'], (string) $data['version'], $data['signature']),
            422,
            'This upload could not be verified.',
        );

        $media = $library->recordUpload($data, $request->user());

        return response()->json($this->present($media, $request), 201);
    }

    /** Rename or set the default alt text. */
    public function update(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('update', $media);

        $data = $request->validate([
            'alt' => ['nullable', 'string', 'max:255'],
            'original_filename' => ['nullable', 'string', 'max:255'],
        ]);

        $media->update($data);

        return response()->json($this->present($media, $request));
    }

    /** Where a file is used, for the detail panel and the delete check. */
    public function usage(Request $request, Media $media): JsonResponse
    {
        Gate::authorize('viewAny', Media::class);

        return response()->json($this->usageOf($media, $request));
    }

    public function destroy(Request $request, Media $media, CloudinaryService $cloudinary): JsonResponse
    {
        Gate::authorize('delete', $media);

        $usage = $this->usageOf($media, $request);

        if ($usage['articles'] !== [] || $usage['doc_pages'] !== [] || $usage['avatars'] > 0) {
            return response()->json([
                'message' => 'This file is still used. Remove it from these articles and doc pages first.',
                ...$usage,
            ], 409);
        }

        $cloudinary->destroy($media->public_id, $media->resource_type);
        $media->delete();

        return response()->json(['deleted' => true]);
    }

    /** @return array{0: string, 1: string} */
    private function filters(Request $request): array
    {
        $q = trim((string) $request->query('q', ''));
        $type = (string) $request->query('type', 'all');

        return [$q, in_array($type, self::TYPES, true) ? $type : 'all'];
    }

    /**
     * @return array{data: list<array<string, mixed>>, meta: array{current_page: int, last_page: int, total: int}}
     */
    private function page(Request $request, string $q, string $type): array
    {
        $query = Media::query()
            ->with('uploader:id,name')
            ->when($q !== '', function (Builder $query) use ($q) {
                $like = '%'.str_replace(['\\', '%', '_'], ['\\\\', '\\%', '\\_'], $q).'%';
                $query->where(fn ($w) => $w->where('original_filename', 'like', $like)
                    ->orWhere('public_id', 'like', $like)
                    ->orWhere('alt', 'like', $like));
            })
            ->when($type === 'images', fn (Builder $query) => $query->images())
            ->when($type === 'documents', fn (Builder $query) => $query->documents())
            ->latest('id');

        // "Unused" needs a usage lookup per file; fine at blog scale (hundreds of files).
        if ($type === 'unused') {
            $ids = $query->pluck('public_id', 'id')
                ->reject(fn (string $publicId) => $this->usage->isReferenced($publicId))
                ->keys();
            $query = Media::query()->with('uploader:id,name')->whereKey($ids)->latest('id');
        }

        $paginator = $query->paginate(self::PER_PAGE)->withQueryString();

        return [
            'data' => $paginator->getCollection()->map(fn (Media $m) => $this->present($m, $request))->values()->all(),
            'meta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'total' => $paginator->total(),
            ],
        ];
    }

    /** @return array<string, mixed> */
    private function present(Media $media, Request $request): array
    {
        return [
            'id' => $media->id,
            'url' => $media->url,
            'thumb_url' => $media->thumbUrl(),
            'name' => $media->displayName(),
            'original_filename' => $media->original_filename,
            'is_image' => $media->isImage(),
            'format' => $media->format,
            'bytes' => $media->bytes,
            'width' => $media->width,
            'height' => $media->height,
            'alt' => $media->alt,
            'uploaded_by' => $media->uploader?->name,
            'created_at' => $media->created_at?->toIso8601String(),
            'can_edit' => $request->user()->can('update', $media),
        ];
    }

    /** @return array{articles: list<array{title: string, edit_url: string|null}>, doc_pages: list<array{id: int, title: string, product: string|null, edit_url: string|null}>, avatars: int} */
    private function usageOf(Media $media, Request $request): array
    {
        $user = $request->user();

        return [
            'articles' => $this->usage->articlesUsing($media->public_id)
                ->map(fn ($a) => [
                    'title' => $a->title,
                    // Authors may only open their own articles.
                    'edit_url' => $user->can('update', $a) ? route('admin.articles.edit', $a) : null,
                ])->values()->all(),
            // Docs are admin-only, so the edit link is shown to admins only.
            'doc_pages' => $this->usage->docPagesUsing($media->public_id)
                ->map(fn (DocPage $page) => [
                    'id' => $page->id,
                    'title' => $page->title,
                    'product' => $page->product?->name,
                    'edit_url' => $user->isAdmin() ? route('admin.docs.pages.edit', $page) : null,
                ])->values()->all(),
            'avatars' => $this->usage->avatarsUsing($media->public_id),
        ];
    }
}
