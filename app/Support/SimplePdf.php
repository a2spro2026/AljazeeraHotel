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
        $this->y -= 13;
    }

    public function gap(float $size = 8): void
    {
        $this->y -= $size;
    }

    public function section(string $text): void
    {
        $this->ensure(28);
        $this->gap(6);
        $top = $this->y + 11;
        $this->fill($this->left, $top - 16, $this->right - $this->left, 18, '0.04 0.09 0.21');
        $this->fill($this->left, $top - 16, 4, 18, '0.77 0.63 0.35');
        $this->write($this->left + 12, $this->y - 1, $text, 10, true, '1 1 1');
        $this->y -= 22;
    }

    public function total(string $text): void
    {
        $this->ensure(22);
        $boxW = 220;
        $x = $this->right - $boxW;
        $this->fill($x, $this->y - 6, $boxW, 18, '0.96 0.93 0.86');
        $this->write($x + 10, $this->y, $text, 9, true, '0.04 0.09 0.21');
        $this->y -= 20;
    }

    /** @param  list<string>  $headers @param  list<list<string>>  $rows @param  list<float>  $widths @param  list<string>  $align */
    public function table(array $headers, array $rows, array $widths, array $align = []): void
    {
        $this->row($headers, $widths, $align, true, false);
        if ($rows === []) {
            $this->ensure(18);
            $this->fill($this->left, $this->y - 4, array_sum($widths), 16, '0.97 0.96 0.93');
            $this->write($this->left + 8, $this->y, 'Aucun élément sur cette période.', 8, false, '0.42 0.46 0.52');
            $this->y -= 18;
            $this->gap(4);

            return;
        }
        foreach ($rows as $i => $row) {
            $this->row($row, $widths, $align, false, $i % 2 === 1);
        }
        $this->gap(6);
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
        $this->fill(0, $this->height - 62, $this->width, 62, '0.04 0.09 0.21');
        $this->fill(0, $this->height - 66, $this->width, 4, '0.77 0.63 0.35');
        $this->write($this->left, $this->height - 28, $this->hotel, 11, true, '0.96 0.91 0.78');
        $this->write($this->left, $this->height - 46, $this->docTitle !== '' ? $this->docTitle : 'Archive séjours', 16, true, '1 1 1');
        if ($this->docSub !== '') {
            $this->write($this->left + 360, $this->height - 44, $this->docSub, 9, false, '0.90 0.84 0.68');
        }
        $this->y = $this->height - 86;
    }

    private function drawFooter(int $page, int $total): void
    {
        $this->fill(0, 0, $this->width, 26, '0.04 0.09 0.21');
        $this->fill(0, 26, $this->width, 3, '0.77 0.63 0.35');
        $this->write($this->left, 10, $this->hotel.'  ·  Archive séjours', 8, false, '0.96 0.91 0.78');
        $label = 'Page '.$page.' / '.$total;
        $this->write($this->right - 58, 10, $label, 8, true, '1 1 1');
    }

    /** @param  list<string>  $cells @param  list<float>  $widths @param  list<string>  $align */
    private function row(array $cells, array $widths, array $align, bool $header, bool $alt): void
    {
        $h = $header ? 16 : 14;
        $this->ensure($h + 4);
        $tableW = array_sum($widths);
        $top = $this->y + 10;
        if ($header) {
            $this->fill($this->left, $top - $h, $tableW, $h, '0.10 0.22 0.42');
        } elseif ($alt) {
            $this->fill($this->left, $top - $h, $tableW, $h, '0.96 0.94 0.89');
        } else {
            $this->fill($this->left, $top - $h, $tableW, $h, '1 1 1');
        }
        $this->stroke($this->left, $top - $h, $tableW, $h, '0.82 0.78 0.68');
        $x = $this->left;
        foreach ($widths as $i => $width) {
            $size = $header ? 8 : 7;
            $text = $this->clip((string) ($cells[$i] ?? ''), $width - 8, $size);
            $tx = $x + 4;
            if (($align[$i] ?? '') === 'right') {
                $tx = $x + $width - 4 - $this->textWidth($text, $size);
            }
            $this->write($tx, $this->y, $text, $size, $header, $header ? '1 1 1' : '0.10 0.16 0.26');
            $x += $width;
        }
        $this->y -= $h;
    }

    private function ensure(float $need): void
    {
        if ($this->page < 0) {
            $this->addPage();
        }
        if ($this->y - $need < 40) {
            $this->addPage();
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
