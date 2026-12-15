<?php

use App\Http\StockQuantity;

test('RF-024 y RNF-004 muestran el stock con cantidades y unidades claras', function (int|float|string $quantity, string $unit, string $label): void {
    expect(StockQuantity::format($quantity, $unit))->toBe($label);
})->with([
    'abreviatura de frasco' => ['12.0000', 'fr', '12 unidades'],
    'frasco singular' => ['1.0000', 'Frasco', '1 unidad'],
    'frasco plural' => ['0.0000', 'frascos', '0 unidades'],
    'botella singular' => ['1.0000', 'bot', '1 botella'],
    'botellas enteras' => ['8.0000', 'bot', '8 botellas'],
    'botellas por miles' => ['8000.0000', 'bot', "8\u{202F}000 botellas"],
    'bidones sin stock' => ['0.0000', 'bid', '0 bidones'],
    'fracción de kilogramo' => ['2.5000', 'kg', '2,5 kg'],
    'cuatro decimales significativos' => ['0.0001', 'm', '0,0001 m'],
    'valor decimal de SQLite' => [0.0123, 'ML', '0,0123 mL'],
    'miles con fracción' => ['12345678.0012', 'm', "12\u{202F}345\u{202F}678,0012 m"],
    'unidad personalizada' => [3, 'bolsita surtida', '3 bolsita surtida'],
    'umbral sin unidad' => ['5.0000', '', '5'],
]);
