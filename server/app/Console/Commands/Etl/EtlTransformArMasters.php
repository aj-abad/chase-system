<?php

namespace App\Console\Commands\Etl;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;

/**
 * Transform cn-db AR staging (ar.* schema) into the canonical AR master tables:
 * cn_locations, sites, principals, programs, cn_customers. Idempotent.
 * `credit_notes` relates to these by code (customer_code / site_code /
 * principal_code / program_code) — no rewrite of credit_notes needed.
 */
class EtlTransformArMasters extends Command
{
    protected $signature = 'etl:transform-ar-masters {--fresh : Accepted for etl:all parity; transform is idempotent}';

    protected $description = 'Transform cn-db AR staging (ar.*) into canonical AR master tables';

    private $now;

    public function handle(): int
    {
        ini_set('memory_limit', '-1');
        DB::connection()->disableQueryLog();
        $this->now = now();

        $this->info('Truncating canonical AR master tables…');
        DB::statement('TRUNCATE cn_customers, programs, principals, sites, cn_locations RESTART IDENTITY CASCADE');

        $this->copy('ar.location', 'cn_locations', ['location_id'], fn ($r) => [
            'legacy_location_id' => $r->location_id, 'name' => $this->t($r->name),
        ]);
        $locationMap = DB::table('cn_locations')->pluck('id', 'legacy_location_id')->all();

        $this->copy('ar.site', 'sites', ['site_code'], fn ($r) => [
            'site_code' => $this->t($r->site_code), 'max_sequence_no' => $r->max_sequence_no, 'max_sequence_code' => $this->t($r->max_sequence_code),
            'max_credit_no' => $r->max_credit_no, 'max_credit_code' => $this->t($r->max_credit_code),
        ]);

        $this->copy('ar.principal', 'principals', ['principal_code'], fn ($r) => ['principal_code' => $this->t($r->principal_code)]);

        $this->copy('ar.program', 'programs', ['program_code'], fn ($r) => [
            'program_code' => $this->t($r->program_code), 'site_code' => $this->t($r->site_code), 'description' => $this->t($r->description),
        ]);

        $this->copy('ar.customer', 'cn_customers', ['customer_id'], fn ($r) => [
            'legacy_code' => $this->t($r->customer_id), 'cn_location_id' => $locationMap[$r->location_id] ?? null, 'legacy_location_id' => $r->location_id,
            'customer_type' => $this->t($r->customer_type), 'name' => $this->t($r->name), 'first_name' => $this->t($r->first_name),
            'last_name' => $this->t($r->last_name), 'middle_initial' => $this->t($r->middle_initial), 'address' => $this->t($r->address),
            'date_of_birth' => $r->date_of_birth, 'place_of_birth' => $this->t($r->place_of_birth), 'sex' => $this->t($r->sex),
            'civil_status' => $this->t($r->civil_status), 'citizenship' => $this->t($r->citizenship), 'occupation' => $this->t($r->occupation),
            'company_name' => $this->t($r->company_name), 'company_address' => $this->t($r->company_address), 'nature_of_business' => $this->t($r->nature_of_business),
            'business_reg_no' => $this->t($r->business_reg_no), 'reference_person' => $this->t($r->reference_person), 'reference_phone_no' => $this->t($r->reference_phone_no),
            'guarantor' => $this->t($r->guarantor), 'guarantor_address' => $this->t($r->guarantor_address), 'bank_reference' => $this->t($r->bank_reference),
            'terms' => $r->terms, 'credit_limit' => $r->credit_limit, 'date_open' => $r->date_open, 'expiration_date' => $r->expiration_date,
            'approved_by' => $this->t($r->approved_by), 'remarks' => $this->t($r->remarks), 'cust_balance' => $r->cust_balance,
            'pdc_balance' => $r->pdc_balance, 'cust_ledger_num' => $r->cust_ledger_num, 'pdc_ledger_num' => $r->pdc_ledger_num,
        ]);

        $this->info('Done.');

        return self::SUCCESS;
    }

    private function copy(string $staging, string $target, array $orderBy, callable $map): void
    {
        $n = 0;
        $q = DB::table($staging);
        foreach ($orderBy as $o) {
            $q->orderBy($o);
        }
        $q->chunk(2000, function ($rows) use ($target, $map, &$n) {
            $batch = [];
            foreach ($rows as $r) {
                $batch[] = $map($r) + ['created_at' => $this->now, 'updated_at' => $this->now];
            }
            if ($batch) {
                DB::table($target)->insert($batch);
            }
            $n += count($batch);
        });
        $this->info("  {$target}: {$n}");
    }

    private function t($v): ?string
    {
        if ($v === null) {
            return null;
        }
        $v = trim((string) $v);

        return $v === '' ? null : $v;
    }
}
