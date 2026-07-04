<?php

use Illuminate\Support\Facades\Artisan;

Artisan::command('inventory:health', function (): void {
    $this->info('Inventory OSS is ready.');
});
