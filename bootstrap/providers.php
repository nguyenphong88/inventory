<?php

return array_values(array_filter([
    App\Providers\AppServiceProvider::class,
    Barryvdh\DomPDF\ServiceProvider::class,
    class_exists(Laravel\Tinker\TinkerServiceProvider::class) ? Laravel\Tinker\TinkerServiceProvider::class : null,
]));
