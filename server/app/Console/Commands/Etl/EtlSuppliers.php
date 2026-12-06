<?php

namespace App\Console\Commands\Etl;

use App\Models\Supplier;

class EtlSuppliers extends EtlCommand
{
    protected $signature = 'etl:suppliers {--fresh : Truncate target table first}';

    protected $description = 'Migrate SUPPLIER from legacy SQL Server to suppliers';

    protected function legacyTable(): string
    {
        return 'SUPPLIER';
    }

    protected function model(): string
    {
        return Supplier::class;
    }

    protected function legacyOrderColumn(): string
    {
        return 'SCODE';
    }

    protected function transformRow(object $row): array
    {
        return [
            'code' => $this->trimOrNull($row->SCODE) ?? '',
            'name' => $this->trimOrNull($row->SNAME),
            'address_street' => $this->trimOrNull($row->SADRST),
            'address_other' => $this->trimOrNull($row->SADROTHER),
            'zip_code' => $this->trimOrNull($row->SADRZIP),
            'email' => $this->trimOrNull($row->SADREMAIL),
            'contact_person' => $this->trimOrNull($row->SCONT),
            'contact_position' => $this->trimOrNull($row->SPOSI),
            'remarks' => $this->trimOrNull($row->SREMK),
            'phone_1' => $this->trimOrNull($row->PHONE1),
            'phone_2' => $this->trimOrNull($row->PHONE2),
            'phone_3' => $this->trimOrNull($row->PHONE3),
            'terms' => $row->TERMS,
            'discount_4' => $row->IDISC4,
            'discount_5' => $row->IDISC5,
            'discount_6' => $row->IDISC6,
            'discount_7' => $row->IDISC7,
            'min_order' => $row->SMINORDER,
            'multiplier' => $row->MULTIPLIER,
            'visit_frequency' => $row->SUPPVISIT,
            'delivery_days' => $row->DELDAYS,
            'status' => $this->trimOrNull($row->STATUS),
            'credit_limit' => $row->CREDITLIMIT,
            'credit_balance' => $row->CREDITBALANCE,
            'debit_memo' => $row->DEBITMEMO,
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
