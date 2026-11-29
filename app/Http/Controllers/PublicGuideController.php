<?php

namespace App\Http\Controllers;

use App\Support\MarketingCatalog;
use Illuminate\View\View;

class PublicGuideController extends Controller
{
    public function workflow(MarketingCatalog $catalog): View
    {
        return view('guides.workflow', [
            'catalog' => $catalog->forLandingPage(),
            'legal' => $catalog->legalContext(),
        ]);
    }

    public function faq(MarketingCatalog $catalog): View
    {
        return view('guides.faq', [
            'catalog' => $catalog->forLandingPage(),
            'legal' => $catalog->legalContext(),
        ]);
    }
}
