<?php

namespace App\Console\Commands\Etl;

use App\Models\DepositoryAccount;

class EtlDepositoryAccounts extends EtlCommand
{
    protected $signature = 'etl:depository-accounts {--fresh : Truncate target table first}';

    protected $description = 'Migrate DEPOACCT from legacy SQL Server to depository_accounts';

    protected function legacyTable(): string
    {
        return 'DEPOACCT';
    }

    protected function model(): string
    {
        return DepositoryAccount::class;
    }

    protected function transformRow(object $row): array
    {
        return [
            'id' => $row->CODE,
            'bank' => $this->trimOrNull($row->BANK),
            'account_number' => $this->trimOrNull($row->ACCTNO),
            'account_name' => $this->trimOrNull($row->ACCTNAME),
            'created_at' => now(),
            'updated_at' => now(),
        ];
    }
}
