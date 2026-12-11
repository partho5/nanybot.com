<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Contracts\View\View;

/** Nany Social's landing page and prices (config/nany_social.php), on the views both apps share: static Blade, page-cached. */
class NanySocialController extends Controller
{
    public function index(): View
    {
        $social = config('nany_social');
        $seo = Seo::make($social['copy']['seo']['title'], $social['copy']['seo']['description'], url('nany-social').'/');

        return view('app-site-landing', ['seo' => $seo, 'page' => $social['page'], 'copy' => $social['copy'], 'prices' => $this->prices($social)]);
    }

    /** The plans and prices at their own address, for search engines and AI tools. */
    public function pricing(): View
    {
        $social = config('nany_social');
        $seo = Seo::make($social['copy']['seo']['pricing_title'], $social['copy']['seo']['pricing_description'], url('nany-social/pricing'));

        return view('app-site-pricing', ['seo' => $seo, 'page' => $social['page'], 'copy' => $social['copy'], 'prices' => $this->prices($social)]);
    }

    /** Posting plans only: video plans are not sold here. */
    private function prices(array $social): array
    {
        return ['plans' => $social['posting_plans'], 'dashboard' => $social['app_url']];
    }
}
