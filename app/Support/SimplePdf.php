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

    public function addPage(): void
    {
        $this->pages[] = '';
        $this->page++;
        $this->y = $this->height - 32;
    }

    public function title(string $text): void
    {
        $this->ensure(22);
        $this->write($this->left, $this->y, $text, 14);
        $this->y -= 18;
    }

    public function line(string $text, int $size = 9): void
    {
        $this->ensure(14);
        $this->write($this->left, $this->y, $text, $size);
        $this->y -= 12;
    }

    public function gap(float $size = 8): void
    {
        $this->y -= $size;
    }

    /** @param  list<string>  $headers @param  list<list<string>>  $rows @param  list<float>  $widths */
    public function table(array $headers, array $rows, array $widths): void
    {
        $this->row($headers, $widths, true);
        if ($rows === []) {
            $this->line('Aucun élément sur cette période.', 8);
            $this->gap(6);

            return;
        }
        foreach ($rows as $row) {
            $this->row($row, $widths, false);
        }
        $this->gap(8);
    }

    public function output(): string
    {
        if ($this->page < 0) {
            $this->addPage();
        }

        $objects = [];
        $objects[] = '<< /Type /Catalog /Pages 2 0 R >>';
        $kids = [];
        $pageCount = count($this->pages);
        $fontId = 3 + ($pageCount * 2);
        for ($i = 0; $i < $pageCount; $i++) {
            $kids[] = (3 + ($i * 2)).' 0 R';
        }
        $objects[] = '<< /Type /Pages /Kids ['.implode(' ', $kids).'] /Count '.$pageCount.' >>';
        for ($i = 0; $i < $pageCount; $i++) {
            $contentId = 4 + ($i * 2);
            $objects[] = '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 '.$this->width.' '.$this->height.'] /Resources << /Font << /F1 '.$fontId.' 0 R >> >> /Contents '.$contentId.' 0 R >>';
            $stream = $this->pages[$i];
            $objects[] = '<< /Length '.strlen($stream)." >>\nstream\n".$stream.'endstream';
        }
        $objects[] = '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica /Encoding /WinAnsiEncoding >>';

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

    /** @param  list<string>  $cells @param  list<float>  $widths */
    private function row(array $cells, array $widths, bool $header): void
    {
        $this->ensure(13);
        $x = $this->left;
        foreach ($widths as $i => $width) {
            $text = $this->clip((string) ($cells[$i] ?? ''), $width - 4, $header ? 8 : 7);
            $this->write($x, $this->y, $text, $header ? 8 : 7);
            $x += $width;
        }
        $this->y -= 11;
    }

    private function ensure(float $need): void
    {
        if ($this->page < 0) {
            $this->addPage();
        }
        if ($this->y - $need < 28) {
            $this->addPage();
        }
    }

    private function write(float $x, float $y, string $text, int $size): void
    {
        $safe = $this->ansi($text);
        $this->pages[$this->page] .= sprintf("BT /F1 %d Tf %.2F %.2F Td (%s) Tj ET\n", $size, $x, $y, $safe);
    }

    private function clip(string $text, float $width, int $size): string
    {
        $max = max(1, (int) floor($width / ($size * 0.48)));
        if (mb_strlen($text) <= $max) {
            return $text;
        }

        return mb_substr($text, 0, max(1, $max - 1)).'.';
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
