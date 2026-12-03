<?php

namespace App\Services\Printing;

/**
 * ESC/POS driver for 58/60 mm thermal sticker printers (e.g. OFFICOM ZJ9200).
 *
 * NOTE: Hardware compatibility is NOT claimed. This implements the common
 * ESC/POS command subset; swap this driver for a TSPL/CPCL implementation
 * via the PrinterDriver interface if the device uses a different language.
 */
class EscPosDriver implements PrinterDriver
{
    public function name(): string
    {
        return 'escpos';
    }

    public function encode(Sticker $sticker): string
    {
        $out = "\x1b\x40"; // ESC @  initialize
        foreach ($sticker->lines as $l) {
            $text = $l['text'] ?? '';
            $bold = $l['bold'] ?? false;
            $align = $l['align'] ?? 'left';
            $size = max(1, min(8, (int)($l['size'] ?? 1)));

            // alignment
            $a = $align === 'center' ? 1 : ($align === 'right' ? 2 : 0);
            $out .= "\x1b\x61" . chr($a);

            // bold
            $out .= "\x1b\x45" . chr($bold ? 1 : 0);

            // character size (width+height)
            $out .= "\x1d\x21" . chr(($size - 1) * 17);

            $out .= $text . "\x0a"; // print + line feed
        }
        $out .= "\x1d\x56\x00"; // GS V 0  partial cut
        return $out;
    }
}
