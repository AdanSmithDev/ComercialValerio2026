<?php

namespace Database\Seeders;

use App\Models\Product;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class ProductReferenceImageSeeder extends Seeder
{
    private const array REFERENCES = [
        'aceite-almendras' => ['Aceite de almendras 30 mL'],
        'aceite-oliva' => ['Aceite de oliva E/V 200 mL'],
        'aceite-vegetal' => ['Aceite vegetal de cocina 900 ml'],
        'arroz' => ['Arroz extra de 1 kg'],
        'azucar-blanca-granel' => ['Azúcar blanca a granel'],
        'azucar-blanca-paquete' => ['Azúcar blanca paquete 1 kg'],
        'azucar-rubia' => ['Azúcar rubia natural de 1 kg'],
        'balon-cuero' => ['Balón de fútbol de cuero'],
        'balon-gas' => ['Balón de gas doméstico 10 kg'],
        'balon-sintetico' => ['Balón de fútbol sintético'],
        'bidon-agua' => [
            'Agua de mesa en bidón de 20 L',
            'Agua de bidón 20 L',
            'Bidón retornable de agua de 20 L',
        ],
        'blusa-basica' => ['Blusa de mujer básica'],
        'cable-duplex' => ['Cable dúplex flexible 2 × 16 AWG'],
        'chancletas-playa' => ['Chancletas playa'],
        'chimpunes' => ['Chimpunes'],
        'cinta-aislante' => ['Cinta aislante negra de 19 mm × 10 m'],
        'cocina-dos-hornillas' => ['Cocina 2 hornillas encendido automático'],
        'delantal-escolar' => ['Delantal escolar de algodón'],
        'galletas-soda' => ['Galletas Soda'],
        'harina' => ['Harina sin preparar paquete 1 kg'],
        'hoz-agricola' => ['Hoz agrícola'],
        'juego-ollas' => ['Juego de ollas domésticas x 6', 'Juego de ollas anodizado x 6'],
        'linterna' => ['Linterna recargable compacta 2 W'],
        'madeja-amarillo-bebe' => ['Madeja de hilo - Amarillo bebe'],
        'madeja-amarillo-oro' => ['Madeja de hilo - Amarillo oro'],
        'madeja-amarillo-patito' => ['Madeja de hilo - Amarillo patito'],
        'madeja-azul' => ['Madeja de hilo - Azul'],
        'madeja-blanco' => ['Madeja de hilo - Blanco'],
        'madeja-celeste' => ['Madeja de hilo - Celeste'],
        'madeja-celeste-bebe' => ['Madeja de hilo - Celeste bebe'],
        'madeja-celeste-turquesa' => ['Madeja de hilo - Celeste turquesa'],
        'madeja-fucsia' => ['Madeja de hilo - Rosado fucsia'],
        'madeja-marron' => ['Madeja de hilo - Marrón'],
        'madeja-morado' => ['Madeja de hilo - Morado'],
        'madeja-morado-bebe' => ['Madeja de hilo - Morado bebe'],
        'madeja-negro' => ['Madeja de hilo - Negro'],
        'madeja-rojo' => ['Madeja de hilo - Rojo'],
        'madeja-rosado' => ['Madeja de hilo - Rosado'],
        'madeja-rosado-bebe' => ['Madeja de hilo - Rosado bebe'],
        'madeja-sandia' => ['Madeja de hilo - Color sandía'],
        'madeja-verde' => ['Madeja de hilo - Verde'],
        'madeja-verde-bebe' => ['Madeja de hilo - Verde bebe'],
        'madeja-verde-fluorescente' => ['Madeja de hilo - Verde fluorescente'],
        'manguera' => ['Manguera de agua'],
        'mochila-nina' => ['Mochila niña'],
        'mochila-nino' => ['Mochila niño'],
        'olla-aluminio' => [
            'Olla aluminio N° 10 000',
            'Olla aluminio N° 100 000',
            'Olla aluminio N° 20 000',
            'Olla aluminio N° 40 000',
            'Olla aluminio N° 500 000',
            'Olla aluminio N° 60 000',
            'Olla aluminio N° 80 000',
        ],
        'olla-arrocera' => ['Olla arrocera eléctrica 1.8 L'],
        'olla-fierro' => [
            'Olla fierro N° 100',
            'Olla fierro N° 200',
            'Olla fierro N° 400',
            'Olla fierro N° 60',
            'Olla fierro N° 80',
        ],
        'ovillo-amarillo-bebe' => ['Ovillo de hilo - Amarillo bebe'],
        'ovillo-amarillo-oro' => ['Ovillo de hilo - Amarillo oro'],
        'ovillo-amarillo-patito' => ['Ovillo de hilo - Amarillo patito'],
        'ovillo-azul' => ['Ovillo de hilo - Azul'],
        'ovillo-blanco' => ['Ovillo de hilo - Blanco', 'Ovillo de algodón mercerizado de 100 g'],
        'ovillo-celeste' => ['Ovillo de hilo - Celeste'],
        'ovillo-celeste-bebe' => ['Ovillo de hilo - Celeste bebe'],
        'ovillo-celeste-turquesa' => ['Ovillo de hilo - Celeste turquesa'],
        'ovillo-fucsia' => ['Ovillo de hilo - Rosado fucsia'],
        'ovillo-marron' => ['Ovillo de hilo - Marrón'],
        'ovillo-morado' => ['Ovillo de hilo - Morado'],
        'ovillo-morado-bebe' => ['Ovillo de hilo - Morado bebe'],
        'ovillo-negro' => ['Ovillo de hilo - Negro'],
        'ovillo-rojo' => ['Ovillo de hilo - Rojo'],
        'ovillo-rosado' => ['Ovillo de hilo - Rosado'],
        'ovillo-rosado-bebe' => ['Ovillo de hilo - Rosado bebe'],
        'ovillo-sandia' => ['Ovillo de hilo - Color sandía'],
        'ovillo-verde' => ['Ovillo de hilo - Verde'],
        'ovillo-verde-bebe' => ['Ovillo de hilo - Verde bebe'],
        'ovillo-verde-fluorescente' => ['Ovillo de hilo - Verde fluorescente'],
        'paila-aluminio' => [
            'Olla paila N° 20',
            'Olla paila N° 22',
            'Olla paila N° 30',
        ],
        'paraguas' => ['Paraguas estándar'],
        'perol-aluminio' => ['Perol aluminio #60'],
        'plato-blanco' => ['Plato porcelana blanco'],
        'plato-decorado' => ['Plato porcelana decorado'],
        'polo-algodon' => ['Polo básico de algodón'],
        'polo-nino' => ['Polo niño básico'],
        'polo-trabajo' => ['Polo de trabajo azul petróleo'],
        'quinua' => ['Quinua blanca a granel'],
        'recipientes-hermeticos' => ['Tapers herméticos colores (set 6)'],
        'sal-marina' => ['Sal marina 1 kg (paquete)'],
        'sillao' => ['Sillao 1 L'],
        'soga' => ['Soga multiuso'],
        'tazas-vidrio' => ['Set tazas vidrio decorado (6)'],
        'te-canela-clavo' => ['Té de canela y clavo (bolsa)'],
        'tela-algodon' => ['Tela de algodón por metro'],
        'toalla-algodon' => ['Toalla algodón premium'],
        'tobillera' => ['Tobillera deportiva'],
        'vinagre-tinto' => ['Vinagre tinto 1 L'],
        'zapato-escolar-hombre' => ['Zapato escolar – Hombre'],
        'zapato-escolar-mujer' => ['Zapato escolar – Mujer'],
        'zapato-escolar-nina' => ['Zapato escolar – Niña'],
    ];

    public function run(): void
    {
        DB::transaction(static function (): void {
            foreach (self::REFERENCES as $image => $nameVariants) {
                $path = 'catalog-media/references/'.$image.'.jpg';
                throw_unless(is_file(public_path($path)), RuntimeException::class, "Falta el archivo {$path}.");

                DB::table('products')
                    ->whereNull('reference_image_path')
                    ->whereIn('name_key', array_map(Product::nameKey(...), $nameVariants))
                    ->update(['reference_image_path' => $path]);
            }
        });
    }
}
