<?php

namespace App\Http\Controllers;

use App\Services\UserGuideVisibilityService;
use Illuminate\Http\Request;
use Illuminate\View\View;

class UserGuideController extends Controller
{
    public function __invoke(Request $request, UserGuideVisibilityService $visibility): View
    {
        $sections = __('ui.guide.sections');
        $sections = is_array($sections) ? $sections : [];

        return view('guide.index', [
            'sections' => $visibility->visibleSections($request->user(), $sections),
        ]);
    }
}
