<?php

namespace App\Console\Commands\Etl;

use App\Models\CostHistory;
use App\Models\Customer;
use App\Models\CustomerHistory;
use App\Models\Item;
use App\Models\ItemHistory;
use App\Models\SupplierHistory;

class EtlHistories extends EtlCommand
{
    protected $signature = 'etl:histories {--fresh}';

    protected $description = 'ETL legacy history tables (ITMHIST/CUSTHIST/COSTHIST/SUPPHIST)';

    protected function legacyTable(): string
    {
        return 'ITMHIST';
    }

    protected function model(): string
    {
        return ItemHistory::class;
    }

    protected function transformRow(object $row): array
    {
        return [];
    }

    public function handle(): int
    {
        // This command overrides the base handle(), so the shared lookup maps must be
        // loaded explicitly. Without these, resolveUserId()/resolveSupplierId() read empty
        // maps → created_by_id/posted_by_id and SUPPHIST.supplier_id all land null.
        $this->loadUserMap();
        $this->loadSupplierMap();

        $itemMap = $this->buildMap(Item::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));
        $customerMap = $this->buildMap(Customer::class, 'id', 'code', fn ($q) => $q->whereNotNull('code'));

        if ($this->option('fresh')) {
            $this->truncateModels([
                SupplierHistory::class,
                CostHistory::class,
                CustomerHistory::class,
                ItemHistory::class,
            ]);
        }

        $now = now()->toDateTimeString();

        // ITMHIST -> item_histories
        // CONTROLNO is the clustered PK so SQL Server serves large chunks efficiently.
        $this->info('Migrating ITMHIST (item histories)...');
        $this->migrateTable('ITMHIST', ItemHistory::class, 'CONTROLNO', 25000, function ($row) use ($itemMap, $now) {
            $itemCode = $this->trimOrNull($row->ITEMCODE);

            return [
                'control_no' => $row->CONTROLNO ?? null,
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'transaction_date' => $this->legacyDate($row->TRDATE ?? null),
                'transaction_time' => $row->TRTIME ?? null,
                'movement_type_id' => $this->resolveMovementTypeId($this->trimOrNull($row->TRTYPE ?? null)),
                'transaction_status' => $this->trimOrNull($row->TRSTAT ?? null),
                'transaction_description' => $this->trimOrNull($row->TRDESC ?? null),
                'doc_no' => $this->nullIfZero($row->DOCNO ?? null),
                'doc_date' => $this->legacyDate($row->DOCDATE ?? null),
                'qty' => $row->QTY ?? null,
                'uom' => $this->trimOrNull($row->UOM ?? null),
                'conversion' => $row->CONV ?? null,
                'sign' => $this->trimOrNull($row->SIGN ?? null),
                'begin_inventory' => $row->BEGINV ?? null,
                'end_inventory' => $row->ENDINV ?? null,
                'location_1' => $this->trimOrNull($row->LOCATION1 ?? null),
                'location_2' => $this->trimOrNull($row->LOCATION2 ?? null),
                'created_by_id' => $this->resolveUserId($row->CREATEDUSER ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'item_cost' => $row->ICOST ?? null,
                'item_price' => $row->IPRICE ?? null,
                'amount' => null,
                'balance' => null,
                'cost' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // CUSTHIST -> customer_histories
        $this->info('Migrating CUSTHIST (customer histories)...');
        $this->migrateTable('CUSTHIST', CustomerHistory::class, 'CONTROLNO', 10000, function ($row) use ($customerMap, $now) {
            $custCode = $this->legacyCustomerCode($row->CUSTCODE ?? null);

            return [
                'control_no' => $row->CONTROLNO ?? null,
                'customer_id' => $custCode ? ($customerMap[$custCode] ?? null) : null,
                'transaction_date' => $this->legacyDate($row->TRANSDATE ?? null),
                'action' => $this->trimOrNull($row->ACTION ?? null),
                'type' => $this->trimOrNull($row->TYPE ?? null),
                'transaction_type' => $this->trimOrNull($row->TYPE ?? null),
                'doc_no' => $this->nullIfZero($row->DOCNO ?? null),
                'ref_no' => $this->trimOrNull($row->REFNUM ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'description' => $this->trimOrNull($row->DESCRIPTION ?? null),
                'amount' => $row->AMOUNT1 ?? null,
                'amount_2' => $row->AMOUNT2 ?? null,
                'balance' => $row->BALANCE ?? null,
                'doc_ref_no' => $this->trimOrNull($row->DOCREFNO ?? null),
                'doc_ref_date' => $this->legacyDate($row->DOCREFDATE ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'rec_no' => $row->RECNO ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // COSTHIST -> cost_histories
        $this->info('Migrating COSTHIST (cost histories)...');
        $this->migrateTable('COSTHIST', CostHistory::class, 'RECNO', 10000, function ($row) use ($itemMap, $now) {
            $itemCode = $this->trimOrNull($row->ITEMCODE ?? null);

            return [
                'item_id' => $itemCode ? ($itemMap[$itemCode] ?? null) : null,
                'supplier_cost' => $row->SUPPCOST ?? null,
                'disc_1' => $row->DISC1 ?? null,
                'disc_2' => $row->DISC2 ?? null,
                'disc_3' => $row->DISC3 ?? null,
                'disc_4' => $row->DISC4 ?? null,
                'disc_5' => $row->DISC5 ?? null,
                'disc_amount' => $row->DISCAMT ?? null,
                'add_1' => $row->ADD1 ?? null,
                'add_2' => $row->ADD2 ?? null,
                'add_3' => $row->ADD3 ?? null,
                'add_4' => $row->ADD4 ?? null,
                'add_5' => $row->ADD5 ?? null,
                'add_amount' => $row->ADDAMT ?? null,
                'cost_add' => $row->COSTADD ?? null,
                'cost_disc' => $row->COSTDISC ?? null,
                'vat_type' => $row->VATTYPE ?? null,
                'vatable' => $row->VATABLE ?? null,
                'vat' => $row->VAT ?? null,
                'cost_net' => $row->COSTNET ?? null,
                'unit_cost_net' => $row->UCOSTNET ?? null,
                'sel_price_1' => $row->SELPRICE1 ?? null,
                'sel_price_2' => $row->SELPRICE2 ?? null,
                'sel_price_3' => $row->SELPRICE3 ?? null,
                'sel_price_4' => $row->SELPRICE4 ?? null,
                'sel_price_5' => $row->SELPRICE5 ?? null,
                'sel_price_6' => $row->SELPRICE6 ?? null,
                'sel_price_7' => $row->SELPRICE7 ?? null,
                'sel_price_8' => $row->SELPRICE8 ?? null,
                'sel_price_9' => $row->SELPRICE9 ?? null,
                'sel_price_10' => $row->SELPRICE10 ?? null,
                'markup_1' => $row->MARKUP1 ?? null,
                'markup_2' => $row->MARKUP2 ?? null,
                'markup_3' => $row->MARKUP3 ?? null,
                'markup_4' => $row->MARKUP4 ?? null,
                'markup_5' => $row->MARKUP5 ?? null,
                'markup_6' => $row->MARKUP6 ?? null,
                'markup_7' => $row->MARKUP7 ?? null,
                'markup_8' => $row->MARKUP8 ?? null,
                'markup_9' => $row->MARKUP9 ?? null,
                'markup_10' => $row->MARKUP10 ?? null,
                'module' => $this->trimOrNull($row->MODULE ?? null),
                'updated_by_id' => $this->resolveUserId($row->UPDATEDUSER ?? null),
                'legacy_updated_at' => $this->legacyDateTime($row->UPDATEDDATE ?? null, $row->UPDATEDTIME ?? null),
                'rec_no' => $row->RECNO ?? null,
                'change_date' => $this->legacyDate($row->TRDATE ?? null),
                'old_cost' => null,
                'new_cost' => null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        // SUPPHIST -> supplier_histories
        $this->info('Migrating SUPPHIST (supplier histories)...');
        $this->migrateTable('SUPPHIST', SupplierHistory::class, 'CONTROLNO', 10000, function ($row) use ($now) {
            $suppCode = $this->trimOrNull($row->SUPPCODE ?? null);

            return [
                'control_no' => $row->CONTROLNO ?? null,
                'supplier_id' => $this->resolveSupplierId($suppCode),
                'transaction_date' => $this->legacyDate($row->TRANSDATE ?? null),
                'action' => $this->trimOrNull($row->ACTION ?? null),
                'type' => $this->trimOrNull($row->TYPE ?? null),
                'transaction_type' => $this->trimOrNull($row->TYPE ?? null),
                'doc_no' => $this->nullIfZero($row->DOCNO ?? null),
                'ref_no' => $this->trimOrNull($row->REFNUM ?? null),
                'ref_date' => $this->legacyDate($row->REFDATE ?? null),
                'description' => $this->trimOrNull($row->DESCRIPTION ?? null),
                'amount' => $row->AMOUNT1 ?? null,
                'amount_2' => $row->AMOUNT2 ?? null,
                'balance' => $row->BALANCE ?? null,
                'doc_ref_no' => $this->trimOrNull($row->DOCREFNO ?? null),
                'doc_ref_date' => $this->legacyDate($row->DOCREFDATE ?? null),
                'posted_by_id' => $this->resolveUserId($row->POSTEDUSER ?? null),
                'posted_at' => $this->legacyDateTime($row->POSTEDDATE ?? null, $row->POSTEDTIME ?? null),
                'rec_no' => $row->RECNO ?? null,
                'created_at' => $now,
                'updated_at' => $now,
            ];
        });

        return self::SUCCESS;
    }
}
