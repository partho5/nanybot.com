<?php

namespace App\Services\Docs;

use App\Services\Blog\PageCache;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Sibling ordering for products, categories and pages. Positions are rewritten with query
 * updates (no model events), so the public cache is flushed once here instead of per row.
 */
class DocOrder
{
    public function __construct(private PageCache $pageCache) {}

    /** A new row goes after the last sibling. */
    public function nextPosition(Builder $siblings): int
    {
        $max = (clone $siblings)->max('position');

        return $max === null ? 0 : ((int) $max + 1);
    }

    /**
     * Rewrites position 0..n for every sibling in the given order. The ids must be exactly the
     * siblings: no foreign ids, none missing, no duplicates.
     *
     * @param  class-string<Model>  $modelClass
     * @param  list<int|string>  $ids
     *
     * @throws ValidationException
     */
    public function apply(Builder $siblings, string $modelClass, array $ids): void
    {
        $ids = array_map('intval', $ids);

        $expected = (clone $siblings)->pluck('id')->map(fn ($id) => (int) $id)->sort()->values()->all();
        $given = $ids;
        sort($given);

        if ($expected !== $given) {
            throw ValidationException::withMessages([
                'ids' => 'The list must contain every item of this group exactly once.',
            ]);
        }

        DB::transaction(function () use ($modelClass, $ids) {
            foreach ($ids as $position => $id) {
                $modelClass::query()->whereKey($id)->update(['position' => $position]);
            }
        });

        $this->pageCache->flush();
    }
}
