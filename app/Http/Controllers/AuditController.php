<?php

namespace App\Http\Controllers;

use App\Support\Pagination;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class AuditController extends Controller
{
    public function activity(Request $request): View
    {
        $query = DB::table('activity_logs')
            ->leftJoin('users', 'users.id', '=', 'activity_logs.user_id')
            ->select('activity_logs.*', 'users.name as user_name')
            ->latest('activity_logs.id');

        if ($request->filled('action')) {
            $query->where('action', 'like', '%'.$request->string('action').'%');
        }

        return view('audit.activity', [
            'logs' => $query->paginate(Pagination::perPage($request))->withQueryString(),
        ]);
    }

    public function logins(Request $request): View
    {
        return view('audit.logins', [
            'logs' => DB::table('login_logs')
                ->leftJoin('users', 'users.id', '=', 'login_logs.user_id')
                ->select('login_logs.*', 'users.name as user_name')
                ->latest('login_logs.id')
                ->paginate(Pagination::perPage($request))
                ->withQueryString(),
        ]);
    }

    public function clearActivity(): RedirectResponse
    {
        DB::table('activity_logs')->truncate();

        return redirect()->route('audit.activity')->with('success', __('ui.audit.activity_cleared'));
    }
}
