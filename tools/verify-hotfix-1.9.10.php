<?php

use Illuminate\Contracts\Console\Kernel;

require dirname(__DIR__).'/vendor/autoload.php';
$app = require dirname(__DIR__).'/bootstrap/app.php';
$app->make(Kernel::class)->bootstrap();

$form = file_get_contents(resource_path('views/documents/form.blade.php'));
if (str_contains($form, 'new MutationObserver(refreshManufacturerChoice)')) {
    throw new RuntimeException('VÃ²ng láº·p MutationObserver váº«n cÃ²n trong form chá»©ng tá»«.');
}
if (! str_contains($form, 'refreshManufacturerChoice()')) {
    throw new RuntimeException('Thiáº¿u cáº­p nháº­t thá»§ cÃ´ng lá»±a chá»n báº£o hÃ nh hÃ£ng.');
}

$auth = file_get_contents(app_path('Http/Controllers/AuthController.php'));
foreach (['last_activity', 'config(\'session.lifetime\'', '$sameClient'] as $needle) {
    if (! str_contains($auth, $needle)) throw new RuntimeException('Thiáº¿u báº£o vá»‡ session: '.$needle);
}

$inventory = file_get_contents(resource_path('views/inventory/show.blade.php'));
if (! str_contains($inventory, '$product->unit?->name')) {
    throw new RuntimeException('Trang tá»“n kho chÆ°a xá»­ lÃ½ Ä‘Æ¡n vá»‹ bá»‹ thiáº¿u.');
}

echo "Hotfix 1.9.10 verification passed.\n";

