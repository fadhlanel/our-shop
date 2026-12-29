<?php

namespace Tests\Unit;

use App\Services\ReceiptScanner;
use PHPUnit\Framework\TestCase;

class ReceiptScannerTest extends TestCase
{
    public function test_it_parses_common_receipt_lines_and_skips_summary_rows(): void
    {
        $scanner = new ReceiptScanner();
        $text = implode("\n", [
            'Indomie Goreng 2 x 3.500 7.000',
            'TOTAL 7.000',
            'Telur Ayam 1 kg Rp 28.000',
            'Gula Pasir Rp 15.000',
            'Kembalian Rp 5.000',
        ]);

        $items = $scanner->parse($text);

        $this->assertCount(3, $items);
        $this->assertSame('Indomie Goreng', $items[0]['name']);
        $this->assertSame(2, $items[0]['qty']);
        $this->assertSame(3500.0, $items[0]['unitPrice']);
        $this->assertSame(7000.0, $items[0]['subtotal']);
        $this->assertSame('Telur Ayam', $items[1]['name']);
        $this->assertSame(1.0, $items[1]['qty']);
        $this->assertSame('kg', $items[1]['unit']);
        $this->assertSame(28000.0, $items[1]['unitPrice']);
        $this->assertSame('Gula Pasir', $items[2]['name']);
        $this->assertSame(15000.0, $items[2]['unitPrice']);
    }
}
