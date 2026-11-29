<?php

namespace App\Http\Controllers;

use App\Support\MarketingCatalog;
use Illuminate\View\View;

class LegalController extends Controller
{
    public function privacy(MarketingCatalog $catalog): View
    {
        return view('legal.privacy', [
            'legal' => $catalog->legalContext(),
        ]);
    }

    public function terms(MarketingCatalog $catalog): View
    {
        return view('legal.terms', [
            'legal' => $catalog->legalContext(),
        ]);
    }

    public function billing(MarketingCatalog $catalog): View
    {
        return view('legal.billing', [
            'legal' => $catalog->legalContext(),
        ]);
    }

    public function verification(MarketingCatalog $catalog): View
    {
        return view('legal.verification', [
            'legal' => $catalog->legalContext(),
            'catalog' => $catalog->forLandingPage(),
        ]);
    }
}
