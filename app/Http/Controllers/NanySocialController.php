<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Contracts\View\View;

/** Nany Social's landing page with its plans and prices (config/nany_social.php): static Blade, page-cached. */
class NanySocialController extends Controller
{
    public function __invoke(): View
    {
        $seo = Seo::make(
            'Nany Social: record once, get it edited, subtitled and posted',
            'Talk to your phone for two minutes. Nany Social edits the video, writes the subtitles and the post text, and publishes it where your customers are. Start with 3 free edited videos.',
            url('nany-social').'/',
        );

        return view('nany-social', ['seo' => $seo, 'social' => config('nany_social')]);
    }
}
