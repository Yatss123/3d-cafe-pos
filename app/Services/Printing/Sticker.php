<?php

namespace App\Services\Printing;

/**
 * A sticker to be printed. Lines have optional formatting flags.
 */
class Sticker
{
    /** @var array<int,array{text:string,bold?:bool,align?:string,size?:int}> */
    public array $lines = [];

    public function line(string $text, bool $bold = false, string $align = 'left', int $size = 1): self
    {
        $this->lines[] = compact('text', 'bold', 'align', 'size');
        return $this;
    }

    public function empty(): self
    {
        $this->lines[] = ['text' => '', 'bold' => false, 'align' => 'left', 'size' => 1];
        return $this;
    }
}
