<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Contracts\View\View;

/** Nany Social's landing page with its plans and prices (config/nany_social.php, config/face_branding.php): static Blade, page-cached. */
class NanySocialController extends Controller
{
    public function index(): View
    {
        $seo = Seo::make(
            'Nany Social: record on your phone, we edit it and post it',
            'Record in Face Branding, our mobile app. Nany Social edits the video with subtitles, writes the post text and publishes it where your customers are. Or post your own content from the website.',
            url('nany-social').'/',
        );

        return view('nany-social', ['seo' => $seo, 'social' => config('nany_social'), 'face' => config('face_branding')]);
    }

    /** The plans and prices at their own address, for search engines and AI tools. */
    public function pricing(): View
    {
        $seo = Seo::make(
            'Nany Social prices: mobile app video editing and website posting plans',
            'Monthly plans from $5 to post your own content, and from $39 for videos AI-edited in our mobile app and posted for you. Teams plan and agency service available.',
            url('nany-social/pricing'),
        );

        return view('nany-social-pricing', ['seo' => $seo, 'social' => config('nany_social'), 'face' => config('face_branding')]);
    }
}
