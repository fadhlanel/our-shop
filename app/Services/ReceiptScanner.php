<?php

namespace App\Services;

use Illuminate\Support\Collection;
use Symfony\Component\Process\Process;

class ReceiptScanner
{
    private const SKIP_WORDS = [
        'total', 'subtotal', 'sub total', 'grand total', 'tunai', 'cash', 'kembali', 'kembalian',
        'diskon', 'discount', 'bayar', 'pembayaran', 'jumlah', 'ppn', 'pajak', 'tax', 'service',
        'member', 'kasir', 'tanggal', 'date', 'struk', 'receipt', 'terima kasih', 'thank',
        'nota', 'invoice', 'kembalian', 'dibayar', 'charge', 'change', 'poin', 'point',
    ];

    public function scan(string $absolutePath): array
    {
        $text = $this->extractText($absolutePath);

        return [
            'text' => $text,
            'items' => $this->parse($text),
        ];
    }

    public function extractText(string $absolutePath): string
    {
        try {
            $process = new Process(['tesseract', $absolutePath, 'stdout', '-l', 'eng', '--psm', '6']);
            $process->setTimeout(60);
            $process->run();
            if (!$process->isSuccessful()) {
                return '';
            }

            return $process->getOutput();
        } catch (\Throwable) {
            return '';
        }
    }

    public function parse(string $text): array
    {
        $items = [];
        foreach (preg_split('/\r\n|\r|\n/', $text) as $rawLine) {
            $line = trim(preg_replace('/\s+/', ' ', $rawLine));
            if ($line === '' || strlen($line) < 4) {
                continue;
            }
            $lower = strtolower($line);
            foreach (self::SKIP_WORDS as $word) {
                if (str_contains($lower, $word)) {
                    continue 2;
                }
            }
            // Lines that look like dates / receipt numbers only.
            if (preg_match('/^[\d\s\/.:\-]+$/', $line)) {
                continue;
            }

            $parsed = $this->parseLine($line);
            if ($parsed) {
                $items[] = array_merge(['raw' => $rawLine], $parsed);
            }
        }

        return $items;
    }

    private function parseLine(string $line): ?array
    {
        // "Nama 2 x 12000 24000" or "Nama 2 x 12000"
        if (preg_match('/^(.+?)\s+(\d+(?:[.,]\d+)?)\s*[xX×]\s*(?:rp\.?\s*)?([\d.,]+)(?:\s*(?:=|:|\s)\s*(?:rp\.?\s*)?([\d.,]+))?$/u', $line, $m)) {
            $name = trim($m[1]);
            $qty = (int) $this->toNumber($m[2]);
            $unitPrice = $this->toNumber($m[3]);
            $subtotal = isset($m[4]) && $m[4] !== '' ? $this->toNumber($m[4]) : $unitPrice * $qty;
            if ($qty >= 1 && $unitPrice > 0 && $this->looksLikeName($name)) {
                return ['name' => $name, 'qty' => $qty, 'unitPrice' => $unitPrice, 'subtotal' => $subtotal];
            }
        }

        // "Nama 2 24000" (qty then line total)
        if (preg_match('/^(.+?)\s+(\d{1,3})\s+(?:rp\.?\s*)?([\d.,]+)$/u', $line, $m)) {
            $name = trim($m[1]);
            $qty = (int) $m[2];
            $subtotal = $this->toNumber($m[3]);
            if ($qty >= 1 && $subtotal > 0 && $this->looksLikeName($name)) {
                return [
                    'name' => $name,
                    'qty' => $qty,
                    'unitPrice' => round($subtotal / $qty, 2),
                    'subtotal' => $subtotal,
                ];
            }
        }

        // "Nama 1 kg Rp 28.000" (quantity with measurement unit)
        if (preg_match('/^(.+?)\s+(\d+(?:[.,]\d+)?)\s*(kg|gram|gr|g|ons|liter|l|pcs|biji|butir|dus|bungkus|pack|botol)\s+(?:rp\.?\s*)?([\d.,]+)$/iu', $line, $m)) {
            $name = trim($m[1]);
            $qty = $this->toNumber($m[2]);
            $price = $this->toNumber($m[4]);
            if ($qty > 0 && $price >= 100 && $this->looksLikeName($name)) {
                return [
                    'name' => $name,
                    'qty' => $qty,
                    'unit' => strtolower($m[3]),
                    'unitPrice' => $price,
                    'subtotal' => round($qty * $price, 2),
                ];
            }
        }

        // "Nama Rp 28.000" (single item, price only)
        if (preg_match('/^(.+?)\s+(?:rp\.?\s*)?([\d.,]+)$/u', $line, $m)) {
            $name = trim(preg_replace('/\b(?:rp\.?)\s*$/i', '', $m[1]));
            $price = $this->toNumber($m[2]);
            if ($price >= 100 && $this->looksLikeName($name)) {
                return ['name' => $name, 'qty' => 1, 'unitPrice' => $price, 'subtotal' => $price];
            }
        }

        return null;
    }

    private function looksLikeName(string $name): bool
    {
        $letters = preg_replace('/[^a-zA-Z]/', '', $name);

        return strlen($letters) >= 2;
    }

    public function toNumber(string $value): float
    {
        $value = preg_replace('/[^\d.,]/', '', $value);
        if ($value === '') {
            return 0.0;
        }
        $hasDot = str_contains($value, '.');
        $hasComma = str_contains($value, ',');

        if ($hasDot && $hasComma) {
            if (strrpos($value, ',') > strrpos($value, '.')) {
                $value = str_replace('.', '', $value);
                $value = str_replace(',', '.', $value);
            } else {
                $value = str_replace(',', '', $value);
            }
        } elseif ($hasComma) {
            if (preg_match('/,\d{3}(?:,\d{3})*$/', $value)) {
                $value = str_replace(',', '', $value);
            } else {
                $value = str_replace(',', '.', $value);
            }
        } elseif ($hasDot) {
            if (preg_match('/^\d{1,3}(?:\.\d{3})+$/', $value)) {
                $value = str_replace('.', '', $value);
            } elseif (substr_count($value, '.') > 1) {
                $value = str_replace('.', '', $value);
            }
        }

        return (float) $value;
    }

    public function matchProduct(?string $name, Collection $products): ?array
    {
        $needle = $this->normalize($name ?? '');
        if ($needle === '') {
            return null;
        }

        $best = null;
        $bestScore = 0;
        foreach ($products as $product) {
            $candidate = $this->normalize($product->name);
            if ($candidate === '') {
                continue;
            }
            if ($candidate === $needle || str_contains($candidate, $needle) || str_contains($needle, $candidate)) {
                $score = 100;
            } else {
                similar_text($needle, $candidate, $percent);
                $score = $percent;
            }
            if ($score > $bestScore) {
                $bestScore = $score;
                $best = $product;
            }
        }

        return $bestScore >= 55 ? ['id' => $best->id, 'name' => $best->name] : null;
    }

    private function normalize(string $value): string
    {
        $value = strtolower($value);
        $value = preg_replace('/[^a-z0-9\s]/', ' ', $value);

        return trim(preg_replace('/\s+/', ' ', $value));
    }
}
