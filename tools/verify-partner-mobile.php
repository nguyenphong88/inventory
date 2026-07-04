<?php

use App\Models\Partner;
use App\Models\User;
use Illuminate\Contracts\Console\Kernel;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\ViewErrorBag;

require dirname(__DIR__) . '/vendor/autoload.php';
$app = require dirname(__DIR__) . '/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

Auth::login(User::query()->whereIn('role', ['super_admin', 'admin'])->firstOrFail());
view()->share('errors', new ViewErrorBag());
$items = Partner::query()->limit(3)->get();
$items->each(fn (Partner $partner) => $partner->setAttribute('sales_revenue', 0));
$partners = new LengthAwarePaginator($items, $items->count(), 30, 1, ['path' => route('partners.index')]);
$html = view('partners.index', ['partners' => $partners, 'suggestions' => $items])->render();

foreach (['partner-mobile-list', 'partner-mobile-summary', 'partner-mobile-detail', 'partner-icon-button edit', 'partner-desktop-table'] as $expected) {
    if (! str_contains($html, $expected)) throw new RuntimeException('Partner mobile UI missing: ' . $expected);
}
if ($items->isNotEmpty() && ! str_contains($html, 'aria-controls="partner-detail-' . $items->first()->id . '"')) {
    throw new RuntimeException('Expandable partner details are not linked correctly.');
}

echo "Partner mobile UI verification passed for {$items->count()} partners.\n";

