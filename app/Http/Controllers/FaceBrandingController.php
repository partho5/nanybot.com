<?php

namespace App\Http\Controllers;

use App\Support\Seo;
use Illuminate\Contracts\View\View;

/** Face Branding's landing page and prices (config/face_branding.php), on the views both apps share: static Blade, page-cached. */
class FaceBrandingController extends Controller
{
    public function index(): View
    {
        $face = config('face_branding');
        $seo = Seo::make($face['copy']['seo']['title'], $face['copy']['seo']['description'], url('face-branding').'/');

        return view('app-site-landing', ['seo' => $seo, 'page' => $face['page'], 'copy' => $face['copy'], 'prices' => $this->prices($face)]);
    }

    /** The plans and prices at their own address, for search engines and AI tools. */
    public function pricing(): View
    {
        $face = config('face_branding');
        $seo = Seo::make($face['copy']['seo']['pricing_title'], $face['copy']['seo']['pricing_description'], url('face-branding/pricing'));

        return view('app-site-pricing', ['seo' => $seo, 'page' => $face['page'], 'copy' => $face['copy'], 'prices' => $this->prices($face)]);
    }

    /** Video plans, Teams and Agency only: posting plans are not sold here. */
    private function prices(array $face): array
    {
        return [
            'plans' => $face['video_plans'],
            'teams' => $face['teams'],
            'agency' => true,
            'single_video' => $face['single_video_price'],
            'dashboard' => config('nany_social.app_url'),
        ];
    }
}
