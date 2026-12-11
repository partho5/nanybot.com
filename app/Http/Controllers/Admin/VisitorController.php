<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\PageVisit;
use Inertia\Inertia;
use Inertia\Response;

/** Read-only list of public page visits (see PageVisit). Nothing here edits or deletes a row. */
class VisitorController extends Controller
{
    public function index(): Response
    {
        return Inertia::render('admin/visitors', [
            'visits' => PageVisit::query()
                ->orderByDesc('visited_at')
                ->orderByDesc('id')
                ->paginate(50)
                ->through(fn (PageVisit $v) => [
                    'id' => $v->id,
                    'visited_at' => $v->visited_at?->toIso8601String(),
                    'visit_details' => $v->visit_details ?? [],
                ]),
        ]);
    }
}
