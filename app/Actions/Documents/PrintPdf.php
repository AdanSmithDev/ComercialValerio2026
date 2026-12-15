<?php

namespace App\Actions\Documents;

class PrintPdf
{
    /**
     * @param  list<string>  $lines
     * @param  list<array{label: string, Sale: int, Order: int}>  $chart
     */
    public function render(string $title, array $lines, array $chart = []): string
    {
        $body = [];
        foreach ($lines as $line) {
            $encoded = $this->encode($line);
            array_push($body, ...explode("\n", wordwrap($encoded, 83, "\n", true)));
        }

        $firstPage = $chart === [] ? 48 : 35;
        $pages = [array_slice($body, 0, $firstPage), ...array_chunk(array_slice($body, $firstPage), 48)];
        $objects = [
            1 => '<< /Type /Catalog /Pages 2 0 R >>',
            2 => '',
            3 => '<< /Type /Font /Subtype /Type1 /BaseFont /Courier /Encoding /WinAnsiEncoding >>',
            4 => '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>',
        ];
        $kids = [];
        foreach ($pages as $index => $page) {
            $pageId = count($objects) + 1;
            $contentId = $pageId + 1;
            $kids[] = "$pageId 0 R";
            $stream = $this->page($this->encode($title), $page, $index + 1, count($pages), $index === 0 ? $chart : []);
            $objects[$pageId] = "<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Resources << /Font << /F1 3 0 R /F2 4 0 R >> >> /Contents $contentId 0 R >>";
            $objects[$contentId] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $objects[2] = '<< /Type /Pages /Count '.count($pages).' /Kids ['.implode(' ', $kids).'] >>';

        $pdf = "%PDF-1.4\n%\xE2\xE3\xCF\xD3\n";
        $offsets = [];
        foreach ($objects as $id => $object) {
            $offsets[] = sprintf("%010d 00000 n \n", strlen($pdf));
            $pdf .= "$id 0 obj\n$object\nendobj\n";
        }
        $xref = strlen($pdf);
        $size = count($objects) + 1;

        return $pdf."xref\n0 $size\n0000000000 65535 f \n".implode('', $offsets)
            ."trailer\n<< /Size $size /Root 1 0 R >>\nstartxref\n$xref\n%%EOF\n";
    }

    /**
     * @param  list<string>  $lines
     * @param  list<array{label: string, Sale: int, Order: int}>  $chart
     */
    private function page(string $title, array $lines, int $number, int $pages, array $chart): string
    {
        $stream = "0.05 0.35 0.32 rg\n";
        $stream .= $this->line($this->encode("Comercial's Valerio"), 46, 801, 'F2', 12);
        $stream .= "0.09 0.17 0.22 rg\n";
        $stream .= $this->line($title, 46, 772, 'F2', 20);
        $stream .= "0.70 0.76 0.78 RG 46 755 m 549 755 l S\n";
        $y = 735;
        if ($chart !== []) {
            $stream .= $this->chart($chart);
            $y = 563;
        }

        foreach ($lines as $line) {
            $stream .= $this->line($line, 46, $y, 'F1', 10);
            $y -= 14;
        }

        return $stream.$this->line($this->encode("Página $number de $pages"), 46, 33, 'F1', 9);
    }

    /** @param list<array{label: string, Sale: int, Order: int}> $data */
    private function chart(array $data): string
    {
        $spacing = intdiv(500, count($data));
        $largest = max(1, ...array_map(static fn (array $row): int => $row['Sale'] + $row['Order'], $data));
        $stream = $this->line($this->encode('Operaciones por día'), 46, 734, 'F2', 11);
        $stream .= "0.05 0.40 0.36 rg 380 732 8 8 re f\n".$this->line('Ventas', 392, 732, 'F1', 9);
        $stream .= "0.23 0.35 0.55 rg 450 732 8 8 re f\n".$this->line('Entregas', 462, 732, 'F1', 9);

        foreach ($data as $index => $entry) {
            $x = 46 + $index * $spacing;
            $sales = (int) round(106 * $entry['Sale'] / $largest);
            $orders = (int) round(106 * $entry['Order'] / $largest);
            $width = max(2, $spacing - 4);
            $top = 602 + $sales;
            $stream .= "0.05 0.40 0.36 rg $x 602 $width $sales re f\n";
            $stream .= "0.23 0.35 0.55 rg $x $top $width $orders re f\n0.09 0.17 0.22 rg\n";
            $stream .= $this->line($this->encode($entry['label']), $x, 588, 'F1', 8);
        }

        return $stream."0.09 0.17 0.22 rg\n";
    }

    private function line(string $encoded, int $x, int $y, string $font, int $size): string
    {
        $escaped = strtr($encoded, ['\\' => '\\\\', '(' => '\\(', ')' => '\\)']);

        return "BT /$font $size Tf $x $y Td ($escaped) Tj ET\n";
    }

    private function encode(string $text): string
    {
        return mb_convert_encoding(str_replace(["\r", "\n", "\t", "\0"], ' ', $text), 'Windows-1252', 'UTF-8');
    }
}
