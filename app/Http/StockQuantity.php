<?php

namespace App\Http;

use App\Domain\Catalog\ProductType;

/** @phpstan-import-type CatalogProduct from \App\Actions\Commerce\BuildCommercialCatalog */
final class StockQuantity
{
    /**
     * @param  list<CatalogProduct>  $products
     * @return list<array<string, mixed>>
     */
    public static function withCatalogLabels(array $products): array
    {
        return array_map(static function (array $product): array {
            $unit = $product['unit'];
            $type = $product['type'];
            $product['stockLabel'] = self::format($product['stock'], $unit);
            $product['options'] = array_map(static function (array $option) use ($unit, $type): array {
                $option['stockLabel'] = self::format($option['stock'], $unit);
                $option['label'] = match ($type) {
                    ProductType::Fixed->value => self::unitLabels($unit)[0],
                    ProductType::Fractional->value => self::format($option['base'], $unit),
                    default => $option['label'],
                };

                return $option;
            }, $product['options']);

            return $product;
        }, $products);
    }

    public static function format(int|float|string $quantity, string $unit = ''): string
    {
        $decimal = is_float($quantity) ? sprintf('%.4F', $quantity) : (string) $quantity;
        [$whole, $fraction] = array_pad(explode('.', $decimal, 2), 2, '');
        $fraction = rtrim($fraction, '0');
        $number = preg_replace('/\B(?=(?:[0-9]{3})+$)/', "\u{202F}", $whole) ?? $whole;

        [$singular, $plural] = self::unitLabels($unit);
        $label = $fraction === '' && ltrim($whole, '-') === '1' ? $singular : $plural;

        return $number.($fraction === '' ? '' : ','.$fraction).($label === '' ? '' : ' '.$label);
    }

    /** @return array{string, string} */
    public static function unitLabels(string $unit): array
    {
        $unit = trim($unit);
        $code = mb_strtolower(rtrim($unit, '.'));

        return match ($code) {
            'bot', 'botella', 'botellas' => ['botella', 'botellas'],
            'bid', 'bidon', 'bidón', 'bidones' => ['bidón', 'bidones'],
            'amp', 'ampolla', 'ampollas' => ['ampolla', 'ampollas'],
            'bar', 'barra', 'barras' => ['barra', 'barras'],
            'bli', 'blí', 'blister', 'blíster', 'blísteres' => ['blíster', 'blísteres'],
            'bolsa', 'bolsas' => ['bolsa', 'bolsas'],
            'caja', 'cajas' => ['caja', 'cajas'],
            'cap', 'capsula', 'cápsula', 'cápsulas' => ['cápsula', 'cápsulas'],
            'cono', 'conos' => ['cono', 'conos'],
            'juego', 'juegos' => ['juego', 'juegos'],
            'lata', 'latas' => ['lata', 'latas'],
            'ovillo', 'ovillos' => ['ovillo', 'ovillos'],
            'paq', 'paquete', 'paquetes' => ['paquete', 'paquetes'],
            'par', 'pares' => ['par', 'pares'],
            'prenda', 'prendas' => ['prenda', 'prendas'],
            'rol', 'roll', 'rollo', 'rollos' => ['rollo', 'rollos'],
            'set', 'sets' => ['set', 'sets'],
            'sob', 'sobre', 'sobres' => ['sobre', 'sobres'],
            'tabl', 'tableta', 'tabletas' => ['tableta', 'tabletas'],
            'tub', 'tubo', 'tubos' => ['tubo', 'tubos'],
            'u', 'ud', 'uds', 'unid', 'unidad', 'unidades', 'fr', 'frasco', 'frascos' => ['unidad', 'unidades'],
            'kg', 'kilo', 'kilos', 'kilogramo', 'kilogramos' => ['kg', 'kg'],
            'g', 'gramo', 'gramos' => ['g', 'g'],
            'mg', 'miligramo', 'miligramos' => ['mg', 'mg'],
            'm', 'metro', 'metros' => ['m', 'm'],
            'cm', 'centímetro', 'centímetros' => ['cm', 'cm'],
            'mm', 'milímetro', 'milímetros' => ['mm', 'mm'],
            'l', 'litro', 'litros' => ['L', 'L'],
            'ml', 'mililitro', 'mililitros' => ['mL', 'mL'],
            default => [$unit, $unit],
        };
    }
}
