<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\CustomerGroup;
use App\Models\CustomerType;
use App\Models\Salesman;

class EtlCustomers extends EtlCommand
{
    protected $signature = 'etl:customers {--fresh : Truncate target table first}';

    protected $description = 'Migrate CUSTOMER from legacy SQL Server to customers';

    protected int $chunkSize = 50000;

    private array $customerTypeMap = [];


    protected function legacyTable(): string
    {
        return 'CUSTOMER';
    }

    protected function model(): string
    {
        return Customer::class;
    }

    public function handle(): int
    {
        // CUSTTYPE and CUSTGRP use DESC as PK — code = trimmed DESC
        $this->customerTypeMap = CustomerType::pluck('id', 'code')->toArray();
        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        $salesmanCode = $this->trimOrNull($row->SALESMAN);
        $salesmanId = $this->resolveSalesmanId($salesmanCode);

        $custType = $this->trimOrNull($row->CUSTTYPE);
        $custTypeId = $custType ? ($this->customerTypeMap[$custType] ?? null) : null;

        $custGrp = $this->trimOrNull($row->CUSTGRP);
        $custGrpId = $this->resolveCustomerGroupId($custGrp);

        return [
            'code' => $this->legacyCustomerCode($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->NAME),
            'address_1' => $this->trimOrNull($row->ADDRESS1),
            'address_2' => $this->trimOrNull($row->ADDRESS2),
            'area_code' => $this->trimOrNull($row->AREACODE),
            'zip_code' => $this->trimOrNull($row->ZIPCODE),
            'price_matrix' => $this->nullIfZero($row->PRCMATRX),
            'price_scheme' => $this->nullIfZero($row->PRCSCHM),
            'remarks' => $this->trimOrNull($row->REMARKS),
            'account_number' => $this->trimOrNull($row->ACCTNO),
            'contact' => $this->trimOrNull($row->CONTACT),
            'email' => $this->trimOrNull($row->EMAIL),
            'phone_1' => $this->trimOrNull($row->PHONE1),
            'phone_2' => $this->trimOrNull($row->PHONE2),
            'phone_3' => $this->trimOrNull($row->PHONE3),
            'salesman_id' => $salesmanId,
            'customer_group_id' => $custGrpId,
            'customer_type_id' => $custTypeId,
            'discount_1' => $row->DISC1,
            'discount_2' => $row->DISC2,
            'discount_3' => $row->DISC3,
            'terms' => $row->TERMS,
            'terms_description' => $this->trimOrNull($row->TERMSDESC),
            'credit_limit' => $row->CREDITLIMIT,
            'credit_balance' => $row->CREDITBALANCE,
            'credit_memo' => $row->CREDITMEMO,
            'deposit' => $row->DEPOSIT,
            'principal_amount' => $row->PRINCIPALAMT,
            'penalty_amount' => $row->PENALTYAMT,
            'due_amount' => $row->DUEAMT,
            'due_date' => $this->legacyDate($row->DUEDATE),
            'tin' => $this->trimOrNull($row->TIN),
            'status' => $this->trimOrNull($row->STATUS),
            'senior' => (bool) $row->SENIOR,
            'points_enabled' => (bool) $row->POINTS,
            'credit_enabled' => (bool) $row->CREDIT,
            'wholesale' => (bool) $row->WHOLESALE,
            'discount_enabled' => (bool) $row->DISCOUNT,
            'pay_type' => $this->trimOrNull($row->PAYTYPE),
            'sc' => $row->SC,
            'penalty' => $row->PENALTY,
            'penalty_addon' => $row->PENALTYADDON,
            'credit_range_1_from' => $this->nullIfZero($row->CRRANGE11),
            'credit_range_1_to' => $this->nullIfZero($row->CRRANGE12),
            'credit_range_2_from' => $this->nullIfZero($row->CRRANGE21),
            'credit_range_2_to' => $this->nullIfZero($row->CRRANGE22),
            'pay_count' => $this->nullIfZero($row->PAYCNT),
            'payment_schedule_1' => $this->nullIfZero($row->PSCHED1),
            'payment_schedule_2' => $this->nullIfZero($row->PSCHED2),
            'picture_path' => $this->trimOrNull($row->PATHPICTURE),
            'area_name' => $this->trimOrNull($row->AREA),
            'route_id' => $this->resolveRouteId($row->ROUTE),
            'print_type' => $this->nullIfZero($row->PRINTTYPE),
            'invoicing' => EtlPicklists::mapInvoicing($this->nullIfZero($row->SITYPE)),
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'updated_by' => $this->resolveUserId($row->UPDATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->UPDATEDDATE, $row->UPDATEDTIME),
        ];
    }
}
