<?php

namespace App\Http\Controllers;

use App\Services\BusinessLookupService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Throwable;

class BusinessLookupController extends Controller
{
    public function __invoke(Request $request, BusinessLookupService $lookup): JsonResponse
    {
        $data = $request->validate(['tax_code' => ['required', 'regex:/^\d{10}(-?\d{3})?$/']]);
        try {
            return response()->json($lookup->lookup($data['tax_code']));
        } catch (Throwable $exception) {
            report($exception);
            return response()->json([
                'message' => $exception->getMessage(),
                'official_url' => 'https://tracuunnt.gdt.gov.vn/tcnnt/mstdn.jsp',
            ], 422);
        }
    }
}
