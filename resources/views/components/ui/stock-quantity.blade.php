@props(['value', 'unit' => ''])

{{ \App\Http\StockQuantity::format($value, $unit) }}
