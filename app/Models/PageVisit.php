<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/** One public page visit, recorded by the beacon script (see VisitController). Never deleted. */
class PageVisit extends Model
{
    public $timestamps = false;

    protected $fillable = ['visited_at', 'visit_details'];

    protected function casts(): array
    {
        return [
            'visited_at' => 'datetime',
            'visit_details' => 'array',
        ];
    }
}
