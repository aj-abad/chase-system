<?php

namespace App\Services\Sms;

/** One structurally-valid item line: `code,qty,uom[,reason]`. */
final class ParsedSmsLine
{
    public function __construct(
        public readonly string $code,
        public readonly int $qty,
        public readonly string $uom,       // normalized PC|CS|WH
        public readonly ?int $reason,      // BOTYPE 1-15, only on AB lines
    ) {}
}
