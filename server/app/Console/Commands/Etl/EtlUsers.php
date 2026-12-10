<?php

namespace App\Console\Commands\Etl;

use App\Models\User;
use Illuminate\Support\Facades\DB;

class EtlUsers extends EtlCommand
{
    protected $signature = 'etl:users {--fresh : Truncate target table first}';

    protected $description = 'Migrate USER and USER@ from legacy SQL Server to users';

    protected function legacyTable(): string
    {
        return 'USER';
    }

    protected function model(): string
    {
        return User::class;
    }

    protected function loadUserMap(): void
    {
        // Skip user map loading — we ARE the users ETL
    }

    /**
     * After importing active users from USER, import archived users from USER@.
     * Overrides the parent hook that runs after the main ETL loop.
     */
    protected function afterImport(): void
    {
        $this->info('Importing archived users from USER@...');

        $existingCodes = DB::table('users')
            ->whereNotNull('code')
            ->pluck('code')
            ->flip()
            ->toArray();

        $now = now();
        $inserted = 0;

        $rows = DB::connection($this->legacyConnection)
            ->select('SELECT * FROM [USER@]');

        foreach ($rows as $row) {
            $data = $this->transformRow($row);
            $code = $data['code'];

            if ($code === '' || isset($existingCodes[$code])) {
                continue; // skip blanks and already-imported users
            }

            $data['is_active'] = false;
            $data['password'] = bcrypt('disabled');

            // Avoid email collision — append a numeric suffix if needed
            $base = $data['email'];
            $suffix = 2;
            while (DB::table('users')->where('email', $data['email'])->exists()) {
                $data['email'] = str_replace('@', $suffix.'@', $base);
                $suffix++;
            }

            DB::table('users')->insert($data);
            $existingCodes[$code] = true;
            $inserted++;
        }

        $this->info("  Inserted {$inserted} archived users (is_active = false).");

        $this->seedSystemUsers($existingCodes, $now);
    }

    /**
     * Seed synthetic accounts for legacy automated markers (e.g. "SMS")
     * that author records in TOS1/etc. but never existed as real USER rows.
     */
    private function seedSystemUsers(array $existingCodes, \DateTimeInterface $now): void
    {
        $systemCodes = ['SMS'];
        $inserted = 0;

        foreach ($systemCodes as $code) {
            if (isset($existingCodes[$code])) {
                continue;
            }

            DB::table('users')->insert([
                'code' => $code,
                'name' => $code.' (system)',
                'email' => $this->codeToEmail($code),
                'password' => bcrypt('disabled'),
                'level' => 'SYSTEM',
                'permissions' => json_encode([]),
                'rate' => 0,
                'is_active' => false,
                'created_at' => $now,
                'updated_at' => $now,
            ]);
            $inserted++;
        }

        if ($inserted > 0) {
            $this->info("  Inserted {$inserted} synthetic system user(s).");
        }
    }

    private function codeToEmail(string $code): string
    {
        // Transliterate accented/special characters to ASCII (Ñ→N, etc.),
        // then strip anything that isn't a letter or digit (handles iconv
        // artefacts like ~N, spaces, punctuation, etc.)
        $ascii = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $code) ?: $code;
        $local = strtolower(preg_replace('/[^a-z0-9]/i', '', $ascii));

        return $local.'@chase.inc';
    }

    protected function transformRow(object $row): array
    {
        $code = $this->trimOrNull($row->CODE) ?? '';

        return [
            'code' => $code,
            'name' => $this->trimOrNull($row->NAME) ?: $code,
            'email' => $this->codeToEmail($code),
            'password' => bcrypt('changeme'),
            'legacy_password' => $this->trimOrNull($row->PASSWORD),
            'level' => $this->trimOrNull($row->LEVEL),
            'permissions' => json_encode([
                'allow' => $this->trimOrNull($row->ALLOW),
                'insert' => $this->trimOrNull($row->INSERT),
                'change' => $this->trimOrNull($row->CHANGE),
                'delete' => $this->trimOrNull($row->DELETE),
                'print' => $this->trimOrNull($row->PRINT),
                'post' => $this->trimOrNull($row->POST),
                'unpost' => $this->trimOrNull($row->UNPOST),
                'cancel' => $this->trimOrNull($row->CANCEL),
                'pos' => $this->trimOrNull($row->POS),
                'system' => $this->trimOrNull($row->SYSTEM),
                'reports' => $this->trimOrNull($row->REPORTS),
            ]),
            'rate' => $row->RATE,
            'is_active' => true,
            'must_change_password' => true,
            'created_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
            'updated_at' => $this->legacyDateTime($row->CREATEDDATE, $row->CREATEDTIME),
        ];
    }
}
