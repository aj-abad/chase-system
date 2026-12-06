<?php

namespace App\Services\Sms;

use App\Models\SmsMessage;

/**
 * Structural parser for salesman order texts. Pure — no DB. Enforces the
 * strict grammar the legacy messages imply (derived from a 60k-message
 * corpus, 93.6% well-formed):
 *
 *   Line 1   S | AB                                  (trx-type)
 *   Line 2   C<digits>                               (customer code)
 *   Line 3+  code,qty,uom            under S         (sales line)
 *            code,qty,uom,reason     under AB        (bad-order line, reason 1-15)
 *
 * UOM ∈ {PC, CS, WH}. Whitespace around commas tolerated; UOM/trx case-
 * insensitive; blank lines dropped. Any off-grammar line rejects the whole
 * message (strict, per-message — matches the legacy SMSLISTU error model).
 *
 * Resolution of customer/item/salesman against masters is the validator's
 * job; this stage only decides shape.
 */
class SmsOrderParser
{
    private const VALID_TRX = ['S', 'AB'];

    private const VALID_UOM = ['PC', 'CS', 'WH'];

    private const REASON_MIN = 1;

    private const REASON_MAX = 15;

    public function parse(string $body): SmsParseResult
    {
        $lines = $this->nonEmptyLines($body);

        if (count($lines) === 0) {
            return SmsParseResult::fail(SmsMessage::STATUS_UNPARSEABLE);
        }

        $trx = strtoupper($lines[0]);
        if (! in_array($trx, self::VALID_TRX, true)) {
            return SmsParseResult::fail(SmsMessage::STATUS_INVALID_TRX);
        }

        // Line 2 must be a customer code C<digits>.
        $customer = $lines[1] ?? '';
        if (! preg_match('/^[Cc]\d+$/', $customer)) {
            return SmsParseResult::fail(SmsMessage::STATUS_INVALID_CUSTOMER);
        }

        $itemLines = array_slice($lines, 2);
        if (count($itemLines) === 0) {
            return SmsParseResult::fail(SmsMessage::STATUS_INVALID_ITEM);
        }

        $parsedLines = [];
        foreach ($itemLines as $line) {
            $parsed = $this->parseItemLine($line, $trx);
            if ($parsed === null) {
                return SmsParseResult::fail(SmsMessage::STATUS_INVALID_ITEM);
            }
            $parsedLines[] = $parsed;
        }

        return SmsParseResult::ok(new ParsedSms($trx, $customer, $parsedLines));
    }

    /** @return string[] trimmed, non-empty lines */
    private function nonEmptyLines(string $body): array
    {
        $raw = preg_split('/\r\n|\r|\n/', $body) ?: [];

        return array_values(array_filter(array_map('trim', $raw), fn ($l) => $l !== ''));
    }

    /**
     * Strict: S lines are exactly 3 fields; AB lines exactly 4 (reason
     * required). Returns null on any structural violation.
     */
    private function parseItemLine(string $line, string $trx): ?ParsedSmsLine
    {
        $fields = array_map('trim', explode(',', $line));
        $expected = $trx === 'AB' ? 4 : 3;
        if (count($fields) !== $expected) {
            return null;
        }

        [$code, $qty, $uom] = [$fields[0], $fields[1], strtoupper($fields[2])];

        if (! preg_match('/^[A-Za-z0-9]+$/', $code)) {
            return null;
        }
        if (! preg_match('/^\d+$/', $qty) || (int) $qty <= 0) {
            return null;
        }
        if (! in_array($uom, self::VALID_UOM, true)) {
            return null;
        }

        $reason = null;
        if ($trx === 'AB') {
            if (! preg_match('/^\d+$/', $fields[3])) {
                return null;
            }
            $reason = (int) $fields[3];
            if ($reason < self::REASON_MIN || $reason > self::REASON_MAX) {
                return null;
            }
        }

        return new ParsedSmsLine($code, (int) $qty, $uom, $reason);
    }
}
