<?php

namespace App\Console\Commands\Etl;

use App\Models\CashDenomination;
use App\Models\CashierDeposit;
use App\Models\CashierSwitching;
use App\Models\Customer;
use App\Models\PaymentRemittance;
use App\Models\PaymentRemittanceItem;

class EtlPaymentRemittances extends EtlCommand
{
    protected $signature = 'etl:payment-remittances {--fresh}';

    protected $description = 'ETL legacy payment remittances (TPRX1/TPRX2/TPRXC/TPRXD/TPRXSW)';

    protected function legacyTable(): string
    {
        return 'TPRX1';
    }

    protected function model(): string
    {
        return PaymentRemittance::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        // Code → id map for resolving the cashier-switching customer FK (TPRXSW).
        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                CashierSwitching::class,
                CashierDeposit::class,
                CashDenomination::class,
                PaymentRemittanceItem::class,
                PaymentRemittance::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // --- TPRX1: Payment Remittance headers ---
        $this->info('Migrating TPRX1 (payment remittances)...');
        $this->migrateTable('TPRX1', PaymentRemittance::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'rs_type' => $this->trimOrNull($row->RSTYPE),
                'pr_date' => $this->legacyDate($row->PRDATE),
                'ref_no' => $this->nullIfZero($row->REFNO),
                'ref_date' => $this->legacyDate($row->REFDATE),
                'arl_no' => $this->nullIfZero($row->ARLNO),
                'arl_date' => $this->legacyDate($row->ARLDATE),
                // Legacy SMANCODE is a numeric scheme absent from the salesmen
                // master, and SMANNAME is free text (often collectors/agents not
                // in the master). Port the name as a snapshot; leave salesman_id
                // null — that FK is for app-created remittances.
                'salesman_name' => $this->trimOrNull($row->SMANNAME),
                'ar_manager_code' => $this->trimOrNull($row->ARMANCODE),
                'ar_manager_name' => $this->trimOrNull($row->ARMANNAME),
                'pr_amount' => $row->PRAMT,
                'cash' => $row->CASH,
                'cheque' => $row->CHEQUE,
                'ar_amount' => $row->AR,
                'ar_collection' => $row->ARCOL,
                'return_amount' => $row->RETAMT,
                'transaction_type' => $this->trimOrNull($row->TRTYPE),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'deposit_doc_no' => $this->nullIfZero($row->DEPODOC),
                'deposit_tag' => (bool) $row->DEPOTAG,
                'deposit_date' => $this->legacyDate($row->DEPODATE),
                'deposit_account' => $this->trimOrNull($row->DEPOACCT),
                'denom_1000' => $row->THOU,
                'denom_500' => $row->HUN5,
                'denom_200' => $row->HUN2,
                'denom_100' => $row->HUN1,
                'denom_50' => $row->FIFT,
                'denom_20' => $row->TWEN,
                'denom_coins' => $row->COIN,
                'denom_10' => $row->TEN,
                'denom_5' => $row->FIVE,
                'denom_1' => $row->ONE,
                'denom_cents' => $row->CENT,
                'remarks' => $this->trimOrNull($row->REMARKS),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'deleted_at' => $this->nullIfZero($row->CANCELLEDDATE)
                    ? $this->legacyDateTime($row->CANCELLEDDATE, $row->CANCELLEDTIME)
                    : null,
                'cancelled_reason' => $this->trimOrNull($row->CANCELLEDREASON),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        $headerMap = $this->buildMap(PaymentRemittance::class, 'id', 'id');

        // --- TPRX2: Payment Remittance items (SI allocations) ---
        $this->info('Migrating TPRX2 (payment remittance items)...');
        $this->migrateTable('TPRX2', PaymentRemittanceItem::class, ['DOCNO', 'RECNO'], 1000, function ($row) use ($headerMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            return [
                'payment_remittance_id' => $headerId,
                'line_number' => $row->RECNO,
                'pr_date' => $this->legacyDate($row->PRDATE),
                'payment_type' => $this->trimOrNull($row->PTYPE),
                'payment_code' => $this->trimOrNull($row->PCODE),
                'si_number' => $row->SINO,
                'amount' => $row->AMOUNT,
                'ref_no' => $this->trimOrNull($row->REFNO),
                'bank' => $this->trimOrNull($row->BANK),
                'account_no' => $this->trimOrNull($row->ACCTNO),
                'account_name' => $this->trimOrNull($row->ACCTNAME),
                'check_no' => $this->trimOrNull($row->CHECKNO),
                'check_date' => $this->legacyDate($row->CHECKDATE),
                'entry_date' => $this->legacyDate($row->ENTRYDATE),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE),
                'company' => $this->trimOrNull($row->COMPANY),
                'deposit_doc_no' => $this->nullIfZero($row->DEPODOC),
                'deposit_date' => $this->legacyDate($row->DEPODATE),
                'deposit_account' => $this->trimOrNull($row->DEPOACCT),
                'deposit_tag' => (bool) $row->DEPOTAG,
                'deposit_remarks' => $this->trimOrNull($row->DEPOREM),
                'denom_1000' => $row->THOU,
                'denom_500' => $row->HUN5,
                'denom_200' => $row->HUN2,
                'denom_100' => $row->HUN1,
                'denom_50' => $row->FIFT,
                'denom_20' => $row->TWEN,
                'denom_coins' => $row->COIN,
                'payment_1' => $row->PAY1,
                'payment_2' => $row->PAY2,
                'payment_3' => $row->PAY3,
                'payment_4' => $row->PAY4,
                'payment_5' => $row->PAY5,
                'payment_count' => $row->PAYCNT,
                'return_amount' => $row->RETAMT,
                'payment_tag' => (bool) $row->PAYTAG,
                'tag' => $this->trimOrNull($row->TAG),
                'is_processed' => (bool) $row->PTAG,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // --- TPRXC: Cash denominations (flat structure: one row per DOCNO) ---
        $this->info('Migrating TPRXC (cash denominations)...');
        $this->migrateTable('TPRXC', CashDenomination::class, 'DOCNO', 1000, function ($row) use ($headerMap, $now) {
            $headerId = $headerMap[$row->DOCNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            return [
                'payment_remittance_id' => $headerId,
                'amount_1000' => $row->A1000,
                'quantity_1000' => $row->Q1000,
                'amount_500' => $row->A500,
                'quantity_500' => $row->Q500,
                'amount_200' => $row->A200,
                'quantity_200' => $row->Q200,
                'amount_100' => $row->A100,
                'quantity_100' => $row->Q100,
                'amount_50' => $row->A50,
                'quantity_50' => $row->Q50,
                'amount_20' => $row->A20,
                'quantity_20' => $row->Q20,
                'coins' => $row->COINS,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // --- TPRXD: Cashier deposits ---
        $this->info('Migrating TPRXD (cashier deposits)...');
        $this->migrateTable('TPRXD', CashierDeposit::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'deposit_date' => $this->legacyDate($row->DOCDATE),
                'deposit_account' => $this->trimOrNull($row->DEPOACCT),
                'deposit_type' => $this->trimOrNull($row->DEPOTYPE),
                'amount' => $row->DEPOAMT,
                'deposit_reference' => $this->trimOrNull($row->DEPOREF),
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        // --- TPRXSW: Cashier switchings (check switching) ---
        $this->info('Migrating TPRXSW (cashier switchings)...');
        $this->migrateTable('TPRXSW', CashierSwitching::class, 'DOCNO', 1000, function ($row) use ($now, $customerMap) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE);

            return [
                'id' => $row->DOCNO,
                'doc_status_id' => $this->resolveDocStatusId($row->DOCSTAT),
                'doc_date' => $this->legacyDate($row->DOCDATE),
                'remarks' => $this->trimOrNull($row->REMARKS),
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'withdrawn_type' => $this->trimOrNull($row->WTYPE),
                'withdrawn_amount' => $row->WAMT,
                'withdrawn_check_no' => $this->trimOrNull($row->WCHECKNO),
                'withdrawn_check_date' => $this->legacyDate($row->WCHECKDATE),
                'withdrawn_bank' => $this->trimOrNull($row->WBANK),
                'withdrawn_check_class' => $this->trimOrNull($row->WCHKCLASS),
                'replacement_type' => $this->trimOrNull($row->RTYPE),
                'replacement_amount' => $row->RAMT,
                'replacement_check_no' => $this->trimOrNull($row->RCHECKNO),
                'replacement_check_date' => $this->legacyDate($row->RCHECKDATE),
                'replacement_bank' => $this->trimOrNull($row->RBANK),
                'replacement_check_class' => $this->trimOrNull($row->RCHKCLASS),
                'replacement_deposit_account' => $this->trimOrNull($row->RDEPOACCT),
                'deposit_doc_no' => $this->nullIfZero($row->DEPODOC),
                'deposit_date' => $this->legacyDate($row->DEPODATE),
                'created_by' => $this->resolveUserId($row->CREATEDUSER),
                'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
                'printed_by_id' => $this->resolveUserId($row->PRINTEDUSER),
                'printed_at' => $this->legacyDateTime($row->PRINTEDDATE, $row->PRINTEDTIME),
                'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME) ?? $now,
                'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME) ?? $now,
            ];
        });

        return self::SUCCESS;
    }
}
