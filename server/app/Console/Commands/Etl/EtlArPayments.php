<?php

namespace App\Console\Commands\Etl;

use App\Models\ArPayment;
use App\Models\ArPaymentItem;

class EtlArPayments extends EtlCommand
{
    protected $signature = 'etl:ar-payments {--fresh}';

    protected $description = 'ETL legacy AR payments (ARP1/ARP2)';

    protected function legacyTable(): string
    {
        return 'ARP1';
    }

    protected function model(): string
    {
        return ArPayment::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        $this->loadUserMap();

        if ($this->option('fresh')) {
            $this->truncateModels([ArPaymentItem::class, ArPayment::class]);
        }

        $now = now()->toDateTimeString();

        // ARP1 → ar_payments
        $this->info('Migrating ARP1 (AR payments)...');
        $this->migrateTable('ARP1', ArPayment::class, 'DOCNO', 1000, function ($row) use ($now) {
            return [
                'id' => $row->DOCNO,
                'doc_date' => $this->legacyDate($row->DOCDATE),
                'delivery_date' => $this->legacyDate($row->DELDATE),
                'arl_doc' => $this->nullIfZero($row->ARLDOC),
                'rs_doc' => $this->nullIfZero($row->RSDOC),
                'amount_arl' => $row->AMTARL,
                'amount_rs' => $row->AMTRS,
                'amount_paid' => $row->AMTPAID,
                'amount_ar' => $row->AMTAR,
                'rs_cash' => $row->RSCASH,
                'rs_check' => $row->RSCHECK,
                'pay_cash' => $row->PAYCASH,
                'pay_check' => $row->PAYCHECK,
                'pay_cm' => $row->PAYCM,
                'pay_cn' => $row->PAYCN,
                'ar_count' => $row->CNTAR,
                'si_count' => $row->CNTSI,
                'paid_count' => $row->CNTPAID,
                'check_count' => $row->CNTCHECK,
                'offset_cash' => $row->OFFSETCASH,
                'offset_check' => $row->OFFSETCHECK,
                'offset_total' => $row->OFFSETTOTAL,
                'collector_code' => $this->trimOrNull($row->COLLCODE),
                'ao_code' => $this->trimOrNull($row->AOCODE),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE, $row->POSTEDTIME),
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

        $headerMap = $this->buildMap(ArPayment::class, 'id', 'id');

        // ARP2 → ar_payment_items
        $this->info('Migrating ARP2 (AR payment items)...');
        $this->migrateTable('ARP2', ArPaymentItem::class, ['ARPNO', 'SINO'], 1000, function ($row) use ($headerMap, $now) {
            $headerId = $headerMap[$row->ARPNO] ?? null;
            if ($headerId === null) {
                return null;
            }

            return [
                'ar_payment_id' => $headerId,
                'si_number' => $this->trimOrNull($row->SINO),
                'check_no' => $this->trimOrNull($row->CHECKNO),
                'customer_code' => $this->legacyCustomerCode($row->CUSTCODE),
                'company' => $this->trimOrNull($row->COMPANY),
                'ar_type' => $this->trimOrNull($row->TYPEAR),
                'gross_amount' => $row->GROSSAMT,
                'balance' => $row->BALANCE,
                'cash_amount' => $row->CASHAMT,
                'check_amount' => $row->CHECKAMT,
                'cm_amount' => $row->CMAMT,
                'cn_amount' => $row->CNAMT,
                'partial_amount' => $row->PARTIALAMT,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // Resolve the sales_invoice_id FK (si_number alone is non-unique).
        $this->info('Resolving ar_payment_items.sales_invoice_id...');
        $linked = \App\Services\ArInvoiceLinker::linkPaymentItems();
        $this->info("  linked {$linked} payment items to invoices");

        return self::SUCCESS;
    }
}
