<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class UserGuideController extends Controller
{
    public function __invoke(): View
    {
        return view('guide.index');
    }
}
