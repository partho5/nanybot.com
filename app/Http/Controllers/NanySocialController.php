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
            'Nany Social: record on your phone, we edit it and post it',
            'Record in the Face Branding app on Android. Nany Social edits the video with subtitles, writes the post text and publishes it where your customers are. Or post your own content from the website.',
            url('nany-social').'/',
        );

        return view('nany-social', ['seo' => $seo, 'social' => config('nany_social')]);
    }
}
