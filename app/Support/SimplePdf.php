<?php

namespace App\Support;

class SimplePdf
{
    private array $pages = [];

    private int $page = -1;

    private float $y = 0;

    private float $width = 841.89;

    private float $height = 595.28;

    private float $left = 28;

    private float $right = 813;

    private string $hotel = 'AL JAZEERA HOTEL';

    private string $docTitle = '';

    private string $docSub = '';

    /** @var array{0: list<string>, 1: list<float>, 2: list<string>}|null */
    private ?array $openTable = null;

    public function brand(string $hotel, string $title, string $sub): void
    {
        $this->hotel = $hotel;
        $this->docTitle = $title;
        $this->docSub = $sub;
    }

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->page++;
        $this->drawChrome();
    }

    public function title(string $text): void
    {
        $this->section($text);
    }

    public function line(string $text, int $size = 9): void
    {
        $this->ensure(16);
        $this->write($this->left, $this->y, $text, $size, false, '0.22 0.28 0.36');
        $this->y -= 14;
    }

    public function gap(float $size = 8): void
    {
        $this->y -= $size;
    }

    public function section(string $text): void
    {
        $this->ensure(92);
        $this->gap(10);
        $this->write($this->left, $this->y, $text, 11, true, '0.06 0.12 0.24');
        $this->y -= 6;
        $this->fill($this->left, $this->y, 42, 1.6, '0.72 0.58 0.30');
        $this->fill($this->left + 46, $this->y + 0.5, $this->right - $this->left - 46, 0.4, '0.86 0.80 0.68');
        $this->y -= 16;
    }

    public function total(string $text): void
    {
        $this->ensure(24);
        $boxW = min($this->right - $this->left, max(236, (mb_strlen($text) * 4.6) + 28));
        $x = $this->right - $boxW;
        $this->fill($x, $this->y - 7, $boxW, 18, '0.97 0.94 0.88');
        $this->fill($x, $this->y - 7, 3, 18, '0.72 0.58 0.30');
        $this->write($x + 12, $this->y - 1, $text, 8, true, '0.06 0.12 0.24');
        $this->y -= 22;
    }

    /** @param  list<array{0: string, 1: string}>  $items */
    public function summary(string $title, array $items): void
    {
        $this->ensure(78);
        $this->gap(8);
        $top = $this->y + 12;
        $h = 62;
        $this->fill($this->left, $top - $h, $this->right - $this->left, $h, '0.06 0.12 0.24');
        $this->fill($this->left, $top - $h, $this->right - $this->left, 2.2, '0.72 0.58 0.30');
        $this->write($this->left + 16, $this->y, $title, 9, true, '0.86 0.74 0.46');
        $this->y -= 22;
        $count = max(1, count($items));
        $slot = ($this->right - $this->left - 24) / $count;
        foreach ($items as $i => $item) {
            $x = $this->left + 16 + ($i * $slot);
            $this->write($x, $this->y + 8, (string) ($item[0] ?? ''), 8, false, '0.86 0.74 0.46');
            $this->write($x, $this->y - 6, (string) ($item[1] ?? ''), 12, true, '1 1 1');
        }
        $this->y = $top - $h - 10;
    }

    /** @param  list<string>  $headers @param  list<list<string>>  $rows @param  list<float>  $widths @param  list<string>  $align */
    public function table(array $headers, array $rows, array $widths, array $align = []): void
    {
        $this->ensure(40);
        $this->openTable = [$headers, $widths, $align];
        $this->row($headers, $widths, $align, true, false);
        if ($rows === []) {
            $this->openTable = null;
            $this->ensure(20);
            $this->fill($this->left, $this->y - 5, array_sum($widths), 18, '0.98 0.96 0.92');
            $this->write($this->left + 10, $this->y, 'Aucun élément sur cette période.', 8, false, '0.45 0.42 0.36');
            $this->y -= 20;
            $this->gap(6);

            return;
        }
        foreach ($rows as $i => $row) {
            $this->row($row, $widths, $align, false, $i % 2 === 1);
        }
        $this->openTable = null;
        $this->gap(8);
    }

    public function output(): string
    {
        if ($this->page < 0) {
            $this->addPage();
        }

        $pageCount = count($this->pages);
        for ($i = 0; $i < $pageCount; $i++) {
            $this->page = $i;
            $this->drawFooter($i + 1, $pageCount);
        }

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $fontId = 3 + ($pageCount * 2);
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (3 + ($i * 2)).' 0 R';
        }
        $objects[] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        for ($i = 0; $i < $pageCount; $i++) {
            $contentId = 4 + ($i * 2);
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$this->width.' '.$this->height.'] /Resources << /Font << /F1 '.$fontId.' 0 R /F2 '.($fontId + 1).' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $stream = $this->pages[$i];
            $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica-Bold /Encoding /WinAnsiEncoding >>';

        $pdf = "%PDF-1.4\n";
        $offsets = [0];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n".$object."\nendobj\n";
        }
        $xref = strlen($pdf);
        $pdf .= "xref\n0 ".(count($objects) + 1)."\n";
        $pdf .= "0000000000 65535 f \n";
        for ($i = 1; $i <= count($objects); $i++) {
            $pdf .= sprintf("%010d 00000 n \n", $offsets[$i]);
        }
        $pdf .= 'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n".$xref."\n%%EOF";

        return $pdf;
    }

    private function drawChrome(): void
    {
        $this->fill(0, 0, $this->width, $this->height, '0.985 0.975 0.955');
        $this->fill(0, $this->height - 78, $this->width, 78, '0.06 0.12 0.24');
        $this->fill(0, $this->height - 82, $this->width, 4, '0.72 0.58 0.30');
        $this->write($this->left, $this->height - 24, $this->hotel, 9, true, '0.86 0.74 0.46');
        $this->write($this->right - 118, $this->height - 24, 'RAPPORT DIRECTION', 8, true, '0.86 0.74 0.46');
        $this->write($this->left, $this->height - 46, $this->docTitle !== '' ? $this->docTitle : 'Archive journalier', 18, true, '1 1 1');
        if ($this->docSub !== '') {
            $this->write($this->left, $this->height - 64, $this->docSub, 9, false, '0.96 0.93 0.86');
        }
        $this->y = $this->height - 104;
    }

    private function drawFooter(int $page, int $total): void
    {
        $this->fill(0, 0, $this->width, 28, '0.06 0.12 0.24');
        $this->fill(0, 28, $this->width, 2.4, '0.72 0.58 0.30');
        $this->write($this->left, 11, $this->hotel.'   ·   Document Direction', 8, false, '0.90 0.84 0.68');
        $label = 'Page '.$page.' / '.$total;
        $this->write($this->right - 62, 11, $label, 8, true, '1 1 1');
    }

    /** @param  list<string>  $cells @param  list<float>  $widths @param  list<string>  $align */
    private function row(array $cells, array $widths, array $align, bool $header, bool $alt): void
    {
        $h = $header ? 18 : 16;
        $this->ensure($h + 6);
        $tableW = array_sum($widths);
        $top = $this->y + 11;
        if ($header) {
            $this->fill($this->left, $top - $h, $tableW, $h, '0.10 0.18 0.32');
        } elseif ($alt) {
            $this->fill($this->left, $top - $h, $tableW, $h, '0.965 0.945 0.905');
        } else {
            $this->fill($this->left, $top - $h, $tableW, $h, '1 1 1');
        }
        $this->fill($this->left, $top - $h, $tableW, 0.35, '0.86 0.80 0.68');
        $x = $this->left;
        foreach ($widths as $i => $width) {
            $size = $header ? 8 : 8;
            $text = $this->clip((string) ($cells[$i] ?? ''), $width - 10, $size);
            $tx = $x + 6;
            if (($align[$i] ?? '') === 'right') {
                $tx = $x + $width - 6 - $this->textWidth($text, $size);
            }
            $this->write($tx, $this->y, $text, $size, $header, $header ? '0.96 0.93 0.86' : '0.12 0.16 0.24');
            $x += $width;
        }
        $this->y -= $h;
    }

    private function ensure(float $need): void
    {
        if ($this->page < 0) {
            $this->addPage();
        }
        if ($this->y - $need < 46) {
            $resume = $this->openTable;
            $this->openTable = null;
            $this->addPage();
            if ($resume !== null) {
                $this->openTable = $resume;
                $this->row($resume[0], $resume[1], $resume[2], true, false);
            }
        }
    }

    private function fill(float $x, float $y, float $w, float $h, string $rgb): void
    {
        $this->pages[$this->page] .= sprintf("%s rg %.2F %.2F %.2F %.2F re f\n", $rgb, $x, $y, $w, $h);
    }

    private function stroke(float $x, float $y, float $w, float $h, string $rgb): void
    {
        $this->pages[$this->page] .= sprintf("%s RG 0.4 w %.2F %.2F %.2F %.2F re S\n", $rgb, $x, $y, $w, $h);
    }

    private function write(float $x, float $y, string $text, int $size, bool $bold, string $rgb): void
    {
        $safe = $this->ansi($text);
        $font = $bold ? 'F2' : 'F1';
        $this->pages[$this->page] .= sprintf("%s rg BT /%s %d Tf %.2F %.2F Td (%s) Tj ET\n", $rgb, $font, $size, $x, $y, $safe);
    }

    private function clip(string $text, float $width, int $size): string
    {
        $max = max(1, (int) floor($width / ($size * 0.50)));
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $max - 1)).'.';
    }

    private function textWidth(string $text, int $size): float
    {
        return mb_strlen($text) * $size * 0.50;
    }

    private function ansi(string $text): string
    {
        $converted = @iconv('UTF-8', 'Windows-1252//TRANSLIT//IGNORE', $text);
        if ($converted === false) {
            $converted = preg_replace('/[^\x20-\x7E]/', '?', $text) ?? '';
        }

        return str_replace(['\\', '(', ')'], ['\\\\', '\\(', '\\)'], $converted);
    }
}
