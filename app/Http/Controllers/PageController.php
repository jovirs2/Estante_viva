<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PageController extends Controller
{
    public function terms(): View
    {
        return view('pages.termos');
    }

    public function privacy(): View
    {
        return view('pages.privacidade');
    }
}
