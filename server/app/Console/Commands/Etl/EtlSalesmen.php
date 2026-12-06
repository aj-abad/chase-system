<?php

namespace App\Console\Commands\Etl;

use App\Models\Salesman;
use App\Models\SalesmanGroup;
use Illuminate\Support\Facades\DB;

class EtlSalesmen extends EtlCommand
{
    protected $signature = 'etl:salesmen {--fresh : Truncate target table first}';

    protected $description = 'Migrate SALESMAN and SALESMAN@ from legacy SQL Server to salesmen';

    private array $groupMap = [];

    protected function legacyTable(): string
    {
        return 'SALESMAN';
    }

    protected function model(): string
    {
        return Salesman::class;
    }

    public function handle(): int
    {
        // SMANGRP uses DESC as PK, and SALESMAN.GROUP references it
        $this->groupMap = SalesmanGroup::pluck('id', 'code')->toArray();

        return parent::handle();
    }

    /**
     * After importing active salesmen from SALESMAN, import archived from SALESMAN@.
     */
    protected function afterImport(): void
    {
        $this->info('Importing archived salesmen from SALESMAN@...');

        $existingCodes = DB::table('salesmen')
            ->whereNotNull('code')
            ->pluck('code')
            ->flip()
            ->toArray();

        $now = now();
        $inserted = 0;

        $rows = DB::connection($this->legacyConnection)
            ->select('SELECT * FROM [SALESMAN@]');

        foreach ($rows as $row) {
            $code = $this->trimOrNull($row->CODE) ?? '';
            if ($code === '' || isset($existingCodes[$code])) {
                continue;
            }

            DB::table('salesmen')->insert([
                'code' => $code,
                'name' => $this->trimOrNull($row->DESC) ?: $code,
                'price_level' => $this->nullIfZero($row->PRCLVL),
                'nature' => $this->trimOrNull($row->NATURE),
                'commission' => $row->COMM,
                'quota' => $row->QUOTA,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $existingCodes[$code] = true;
            $inserted++;
        }

        $this->info("  Inserted {$inserted} archived salesmen.");

        $this->seedSalesmanPhones();
    }

    /**
     * Legacy repurposed SALESMAN.NATURE to hold the salesman's mobile number
     * (bare 10-digit, e.g. 9509316861) — that column was the SMS sender →
     * salesman mapping. Seed the salesman_phones registry from it, normalized
     * to the +63XXXXXXXXXX form SMS senders use. Live SALESMAN only: archived
     * salesmen's numbers may have been reassigned, and legacy validated
     * against the live table.
     */
    private function seedSalesmanPhones(): void
    {
        $idByCode = DB::table('salesmen')
            ->whereNotNull('code')
            ->pluck('id', 'code');

        $now = now();
        $seeded = 0;
        $skipped = 0;

        $rows = DB::connection($this->legacyConnection)
            ->select('SELECT CODE, NATURE FROM SALESMAN');

        foreach ($rows as $row) {
            $digits = preg_replace('/\D/', '', (string) $row->NATURE);
            $last10 = substr($digits, -10);
            if (strlen($digits) < 10 || ! str_starts_with($last10, '9')) {
                continue; // not a PH mobile number
            }
            $phone = '+63'.$last10;

            $salesmanId = $idByCode[$this->trimOrNull($row->CODE) ?? ''] ?? null;
            if ($salesmanId === null) {
                continue;
            }

            if (DB::table('salesman_phones')->where('phone', $phone)->exists()) {
                $skipped++;

                continue;
            }

            DB::table('salesman_phones')->insert([
                'salesman_id' => $salesmanId,
                'phone' => $phone,
                'label' => 'legacy NATURE',
                'is_active' => true,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $seeded++;
        }

        $this->info("  Seeded {$seeded} salesman phones from SALESMAN.NATURE ({$skipped} already registered).");
    }

    protected function transformRow(object $row): array
    {
        $groupName = $this->trimOrNull($row->GROUP);
        $groupId = $groupName ? ($this->groupMap[$groupName] ?? null) : null;

        return [
            'code' => $this->trimOrNull($row->CODE) ?? '',
            'name' => $this->trimOrNull($row->DESC),
            'type' => $this->trimOrNull($row->TYPE),
            'price_level' => $this->nullIfZero($row->PRCLVL),
            'nature' => $this->trimOrNull($row->NATURE),
            'salesman_group_id' => $groupId,
            'commission' => $row->COMM,
            'quota' => $row->QUOTA,
            'created_by' => $this->resolveUserId($row->CREATEDUSER),
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
