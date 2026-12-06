<?php

namespace App\Services\Sms;

use App\Models\Customer;
use App\Models\Item;
use App\Models\SalesmanPhone;
use App\Models\SmsMessage;
use Illuminate\Support\Facades\DB;

/**
 * Resolves a structurally-parsed SMS against master data, in the legacy
 * rejection order: salesman (by sender phone) → customer → items. The first
 * unresolved entity decides the error bucket, mirroring the legacy SMSLISTU
 * taxonomy. Pure read — no writes.
 */
class SmsOrderValidator
{
    public function validate(ParsedSms $parsed, string $senderPhone): SmsValidationResult
    {
        $salesmanId = $this->resolveSalesman($senderPhone);
        if ($salesmanId === null) {
            return SmsValidationResult::fail(SmsMessage::STATUS_INVALID_SALESMAN);
        }

        $customerId = $this->resolveCustomer($parsed->customerCode);
        if ($customerId === null) {
            return SmsValidationResult::fail(SmsMessage::STATUS_INVALID_CUSTOMER);
        }

        $itemMap = $this->resolveItems($parsed->lines);
        if ($itemMap === null) {
            return SmsValidationResult::fail(SmsMessage::STATUS_INVALID_ITEM);
        }

        $lines = [];
        foreach ($parsed->lines as $line) {
            $lines[] = new ValidatedSmsLine(
                itemId: $itemMap[strtoupper($line->code)],
                code: $line->code,
                qty: $line->qty,
                uom: $line->uom,
                reason: $line->reason,
            );
        }

        return SmsValidationResult::ok(
            new ValidatedSms($parsed->trxType, $salesmanId, $customerId, $lines)
        );
    }

    private function resolveSalesman(string $senderPhone): ?int
    {
        return SalesmanPhone::query()
            ->where('phone', trim($senderPhone))
            ->where('is_active', true)
            ->value('salesman_id');
    }

    /**
     * Match the SMS customer token to a customer regardless of zero-padding:
     * strip the leading C and leading zeros on both sides, compare the cores.
     * `C8180` == `C08180` == customer whose code is `C8180`/`C08180`.
     */
    private function resolveCustomer(string $token): ?int
    {
        $core = ltrim(preg_replace('/^[Cc]/', '', $token), '0');
        if ($core === '') {
            $core = '0';
        }

        return Customer::query()
            ->whereRaw("ltrim(regexp_replace(code, '^[Cc]', ''), '0') = ?", [$core])
            ->value('id');
    }

    /**
     * Resolve every line's item code in one query (case-insensitive). Returns
     * null if ANY code is unknown — strict, whole-message rejection.
     *
     * @param  ParsedSmsLine[]  $lines
     * @return array<string,int>|null upper(code) => item id
     */
    private function resolveItems(array $lines): ?array
    {
        $codes = array_values(array_unique(array_map(fn ($l) => strtoupper($l->code), $lines)));

        $found = Item::query()
            ->whereIn(DB::raw('upper(code)'), $codes)
            ->get(['id', 'code']);

        $map = [];
        foreach ($found as $item) {
            $map[strtoupper($item->code)] = $item->id;
        }

        foreach ($codes as $code) {
            if (! isset($map[$code])) {
                return null;
            }
        }

        return $map;
    }
}
