<?php

namespace App\Http\Controllers;

use App\Services\SystemDataResetService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SystemController extends Controller
{
    public function info(SystemDataResetService $reset): View
    {
        return view('system.info', [
            'version' => config('inventory.version'),
            'changelog' => collect(array_slice(config('inventory.changelog', []), 0, 6, true))
                ->map(fn (array $changes, string $release): array => trans('ui.release_notes.' . str_replace('.', '_', $release), [], app()->getLocale()) !== 'ui.release_notes.' . str_replace('.', '_', $release)
                    ? trans('ui.release_notes.' . str_replace('.', '_', $release), [], app()->getLocale())
                    : $changes)
                ->all(),
            'dataRecordCount' => array_sum($reset->counts()),
        ]);
    }

    public function resetData(Request $request, SystemDataResetService $reset): RedirectResponse
    {
        abort_unless($request->user()?->isSuperAdmin(), 403);
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'confirmation_text' => ['required', 'in:XOA TOAN BO DU LIEU'],
            'confirmed' => ['accepted'],
        ], [
            'current_password.current_password' => __('ui.system.reset_password_invalid'),
            'confirmation_text.in' => __('ui.system.reset_confirmation_invalid'),
            'confirmed.accepted' => __('ui.system.reset_confirm_required'),
        ]);

        $reset->reset((int) $request->user()->id, $request->hasSession() ? $request->session()->getId() : null);

        return redirect()->route('system.info')->with('success', __('ui.system.data_reset'));
    }

    public function license()
    {
        return response()->file(base_path('LICENSE'), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
