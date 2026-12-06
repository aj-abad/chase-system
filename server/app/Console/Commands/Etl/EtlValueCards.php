<?php

namespace App\Console\Commands\Etl;

use App\Models\Customer;
use App\Models\CustomerValueCard;

class EtlValueCards extends EtlCommand
{
    protected $signature = 'etl:value-cards {--fresh : Truncate target table first}';

    protected $description = 'Migrate CUSTVC from legacy SQL Server to customer_value_cards';

    private array $customerMap = [];

    protected function legacyTable(): string
    {
        return 'CUSTVC';
    }

    protected function model(): string
    {
        return CustomerValueCard::class;
    }

    public function handle(): int
    {
        $this->customerMap = $this->buildMap(Customer::class, 'id', 'code');

        return parent::handle();
    }

    protected function transformRow(object $row): array
    {
        $code = $this->legacyCustomerCode($row->CODE);
        $customerId = $code ? ($this->customerMap[$code] ?? null) : null;

        if (! $customerId) {
            return [];
        }

        $status = match ((int) ($row->VCSTATUS ?? 0)) {
            1 => 'active',
            2 => 'expired',
            default => 'inactive',
        };

        return [
            'customer_id' => $customerId,
            'card_number' => $this->trimOrNull($row->VCNO) ?? '',
            'status' => $status,
            'enrolled_at' => $this->legacyDate($row->VSMEMBERDATE) ?? $this->legacyDate($row->VSBDATE),
            'expires_at' => $this->legacyDate($row->VCEXPIRYDATE),
            'total_earned' => $row->VCEARNED ?? 0,
            'total_claimed' => $row->VCCLAIMED ?? 0,
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
