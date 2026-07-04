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
            'changelog' => array_slice(config('inventory.changelog', []), 0, 2, true),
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
            'current_password.current_password' => 'Mật khẩu quản trị không chính xác.',
            'confirmation_text.in' => 'Câu xác nhận chưa chính xác.',
            'confirmed.accepted' => 'Bạn phải xác nhận đã hiểu dữ liệu không thể khôi phục.',
        ]);

        $reset->reset((int) $request->user()->id, $request->hasSession() ? $request->session()->getId() : null);

        return redirect()->route('system.info')->with('success', 'Đã xóa toàn bộ dữ liệu. Tài khoản người dùng được giữ nguyên.');
    }

    public function license()
    {
        return response()->file(base_path('LICENSE'), ['Content-Type' => 'text/plain; charset=UTF-8']);
    }
}
