<?php

namespace App\Services\Printing;

interface PrinterDriver
{
    /**
     * Encode a sticker into a raw byte stream for the printer.
     */
    public function encode(Sticker $sticker): string;

    /**
     * Driver identifier (escpos, tspl, cpcl, ...).
     */
    public function name(): string;
}
