<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class TaxReportController extends Controller
{
    public function index(Request $request): View
    {
        $this->ensureEnabled();
        [$from, $to] = $this->period($request);
        $rows = $this->rows($from, $to);
        $summary = $rows->groupBy('type')->map(fn ($items) => [
            'net' => (int) $items->sum('net_amount'),
            'tax' => (int) $items->sum('tax_amount'),
            'gross' => (int) $items->sum('gross_amount'),
        ]);
        $rates = $rows->groupBy(fn ($row) => $row->type.'|'.$row->vat_rate)->map(fn ($items) => (object) [
            'type' => $items->first()->type,
            'vat_rate' => $items->first()->vat_rate,
            'net_amount' => $items->sum('net_amount'),
            'tax_amount' => $items->sum('tax_amount'),
            'gross_amount' => $items->sum('gross_amount'),
        ])->values()->sortBy(['type', 'vat_rate']);

        return view('tax-reports.index', compact('from', 'to', 'rows', 'summary', 'rates'));
    }

    public function export(Request $request): StreamedResponse
    {
        $this->ensureEnabled();
        [$from, $to] = $this->period($request);
        $rows = $this->rows($from, $to);

        return response()->streamDownload(function () use ($rows): void {
            $output = fopen('php://output', 'w');
            fwrite($output, "\xEF\xBB\xBF");
            fputcsv($output, [
                __('ui.tax_reports.csv_type'),
                __('ui.tax_reports.csv_document_code'),
                __('ui.tax_reports.csv_date'),
                __('ui.tax_reports.csv_partner'),
                __('ui.tax_reports.csv_tax_code'),
                __('ui.tax_reports.csv_net_amount'),
                __('ui.tax_reports.csv_vat'),
                __('ui.tax_reports.csv_tax_amount'),
                __('ui.tax_reports.csv_gross_amount'),
            ]);

            foreach ($rows as $row) {
                fputcsv($output, [
                    $row->type === 'sale' ? __('ui.tax_reports.output') : __('ui.tax_reports.input'),
                    $row->code,
                    $row->document_date,
                    $row->partner_name,
                    $row->tax_code,
                    $row->net_amount,
                    $row->vat_rate,
                    $row->tax_amount,
                    $row->gross_amount,
                ]);
            }

            fclose($output);
        }, 'vat-report-'.$from.'-'.$to.'.csv', ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    private function rows(string $from, string $to)
    {
        return DB::table('document_items as items')
            ->join('documents', 'documents.id', '=', 'items.document_id')
            ->join('partners', 'partners.id', '=', 'documents.partner_id')
            ->whereIn('documents.type', ['purchase', 'sale'])
            ->where(fn ($query) => $query
                ->where('documents.fulfillment_mode', '!=', 'warehouse')
                ->orWhere('documents.fulfillment_status', 'fulfilled'))
            ->whereBetween('documents.document_date', [$from, $to])
            ->selectRaw(
                'documents.type, documents.code, documents.document_date, partners.name partner_name, partners.tax_code,
                 items.vat_rate, SUM(items.net_unit_price * items.quantity) net_amount,
                 SUM(items.tax_amount) tax_amount, SUM(items.line_total) gross_amount'
            )
            ->groupBy('documents.type', 'documents.code', 'documents.document_date', 'partners.name', 'partners.tax_code', 'items.vat_rate')
            ->orderBy('documents.document_date')
            ->orderBy('documents.code')
            ->get();
    }

    private function period(Request $request): array
    {
        $from = $request->date('from')?->toDateString() ?? now()->startOfQuarter()->toDateString();
        $to = $request->date('to')?->toDateString() ?? today()->toDateString();
        abort_if($from > $to, 422, __('ui.tax_reports.invalid_period'));

        return [$from, $to];
    }

    private function ensureEnabled(): void
    {
        abort_unless(config('inventory.accounting_enabled') && config('inventory.vat_enabled'), 404);
    }
}
