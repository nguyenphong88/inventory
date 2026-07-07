<?php

use App\Http\Controllers\DocumentController;
use App\Models\InventoryDocument;
use App\Models\User;
use App\Services\VietnameseNumber;
use App\Services\PdfRenderer;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

view()->share('errors', new ViewErrorBag());
Auth::login(User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail());
$controller = app(DocumentController::class);
$count = 0;
$pageMargin = ((int) (DB::table('settings')->where('key', 'print_margin')->value('value') ?: 8)) * 72 / 25.4;

foreach (InventoryDocument::query()->with('partner')->get() as $document) {
    $type = $document->type;
    $show = $controller->show($type, $document)->render();
    if (! str_contains($show, $document->code) || ! str_contains($show, __('ui.documents.product'))) {
        throw new RuntimeException("View render failed for {$document->code}");
    }

    $print = $controller->print($type, $document, app(VietnameseNumber::class))
        ->with('autoPrint', false)
        ->render();
    if (! str_contains($print, __('ui.documents.print_col_category')) || str_contains($print, '<th>VAT</th>') || ! str_contains($print, $document->code)) {
        throw new RuntimeException("Print render failed for {$document->code}");
    }

    try {
        $wrapper = app(PdfRenderer::class)->make($print);
        $wrapper->render();
        $dompdf = $wrapper->getDomPDF();
        $pageWidth = $dompdf->getCanvas()->get_width();
        $contentRight = $pageWidth - $pageMargin;

        foreach ($dompdf->getTree() as $frame) {
            $node = $frame->get_node();
            if (! $node instanceof DOMElement) {
                continue;
            }
            $class = ' '.$node->getAttribute('class').' ';
            if (! str_contains($class, ' sheet ') && ! str_contains($class, ' items ') && ! str_contains($class, ' summary ') && ! str_contains($class, ' document-code ')) {
                continue;
            }
            $x = $frame->get_position('x');
            if ($x === null) {
                continue;
            }
            $right = $x + $frame->get_margin_width();
            if ($right > $contentRight + 0.75) {
                throw new RuntimeException(sprintf(
                    'Frame %s of %s overflows the printable right boundary by %.2fpt.',
                    $node->getAttribute('class'),
                    $document->code,
                    $right - $contentRight
                ));
            }
        }
        $pdf = $wrapper->output();
    } catch (Throwable $e) {
        file_put_contents(storage_path('app/failed-document-print.html'), $print);
        throw new RuntimeException("PDF render failed for {$document->code}: ".$e->getMessage(), 0, $e);
    }

    if (strlen($pdf) < 1000) {
        throw new RuntimeException("PDF output is too small for {$document->code}");
    }
    $count++;
}

echo "Document verification passed: rendered show/print/PDF for {$count} purchase, sale and quotation records.\n";

