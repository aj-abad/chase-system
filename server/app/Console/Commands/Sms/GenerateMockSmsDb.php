<?php

namespace App\Console\Commands\Sms;

use App\Models\Customer;
use App\Models\Item;
use Illuminate\Console\Command;
use PDO;

/**
 * Generate a mock Android `sms`-schema SQLite file that the SqliteSmsSource
 * reads — standing in for a real salesman's phone until the transport is
 * chosen. Bodies are drawn from the empirically-derived legacy grammar
 * (S/AB header, C<cust> line, code,qty,uom lines) using real customer/item
 * codes, plus a deliberate slice of junk to exercise every error path.
 *
 *   php artisan sms:mock-db --out=storage/app/sms/mock.db --count=200 --seed=42
 *
 * Prints the synthetic sender phones at the end: register a SUBSET against
 * salesmen so the rest land in the INVALID_SALESMAN bucket on ingest.
 */
class GenerateMockSmsDb extends Command
{
    protected $signature = 'sms:mock-db
        {--out=storage/app/sms/mock.db : Output SQLite path}
        {--count=200 : Number of messages to generate}
        {--seed=42 : RNG seed for reproducibility}';

    protected $description = 'Generate a mock Android-sms SQLite file of salesman order texts';

    private const UOMS = ['pc', 'cs', 'wh'];

    public function handle(): int
    {
        mt_srand((int) $this->option('seed'));

        $custCodes = Customer::query()->inRandomOrder()->limit(60)->pluck('code')->filter()->values()->all();
        $itemCodes = Item::query()->inRandomOrder()->limit(120)->pluck('code')->filter()->values()->all();

        if (count($custCodes) < 2 || count($itemCodes) < 5) {
            $this->error('Need customers and items in the DB to seed realistic messages. Run the ETL first.');

            return self::FAILURE;
        }

        // Five synthetic senders; the ingester resolves them via salesman_phones.
        // Leave some unregistered to produce INVALID_SALESMAN.
        $phones = [];
        for ($i = 0; $i < 5; $i++) {
            $phones[] = '+639'.str_pad((string) mt_rand(100000000, 999999999), 9, '0', STR_PAD_LEFT);
        }

        $out = $this->resolveOutPath();
        @unlink($out);
        $pdo = new PDO('sqlite:'.$out);
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        $pdo->exec('CREATE TABLE sms (_id INTEGER PRIMARY KEY, address TEXT, body TEXT, date INTEGER, date_sent INTEGER)');

        $insert = $pdo->prepare('INSERT INTO sms (_id, address, body, date, date_sent) VALUES (?, ?, ?, ?, ?)');

        $count = (int) $this->option('count');
        $baseMs = (time() - 86400) * 1000; // started ~yesterday
        $prev = null;        // for duplicate injection
        $counts = [];

        for ($id = 1; $id <= $count; $id++) {
            $phone = $phones[array_rand($phones)];
            $roll = mt_rand(1, 100);

            if ($roll <= 5 && $prev !== null) {
                // 5% duplicate — same sender + body within the window
                [$phone, $body] = $prev;
                $kind = 'duplicate';
            } elseif ($roll <= 11) {
                $body = $this->badOrderBody($custCodes, $itemCodes);  // 6% AB bad-order
                $kind = 'bad-order';
            } elseif ($roll <= 13) {
                $body = $this->unknownCustomerBody($itemCodes);       // 2% unknown customer
                $kind = 'unknown-customer';
            } elseif ($roll <= 14) {
                $body = $this->badUomBody($custCodes, $itemCodes);    // 1% bad uom
                $kind = 'bad-uom';
            } elseif ($roll <= 15) {
                $body = $this->junkBody();                            // 1% free-text junk
                $kind = 'junk';
            } else {
                $body = $this->salesBody($custCodes, $itemCodes);     // ~85% valid sales
                $kind = 'sales';
            }

            $ms = $baseMs + $id * 37_000; // ~37s apart
            $insert->execute([$id, $phone, $body, $ms, $ms - 2_000]);
            $prev = [$phone, $body];
            $counts[$kind] = ($counts[$kind] ?? 0) + 1;
        }

        $this->info("Wrote {$count} messages to {$out}");
        $this->table(['kind', 'count'], collect($counts)->map(fn ($n, $k) => [$k, $n])->values()->all());
        $this->newLine();
        $this->line('Synthetic senders (register a SUBSET against salesmen via salesman_phones):');
        foreach ($phones as $p) {
            $this->line('  '.$p);
        }

        return self::SUCCESS;
    }

    private function salesBody(array $custCodes, array $itemCodes): string
    {
        $lines = ['S', $custCodes[array_rand($custCodes)]];
        foreach ($this->pickItems($itemCodes) as $code) {
            $lines[] = $code.','.mt_rand(1, 24).','.self::UOMS[array_rand(self::UOMS)];
        }

        return implode("\n", $lines);
    }

    private function badOrderBody(array $custCodes, array $itemCodes): string
    {
        $lines = ['AB', $custCodes[array_rand($custCodes)]];
        foreach ($this->pickItems($itemCodes) as $code) {
            // 4th field = BOTYPE reason code (1-15)
            $lines[] = $code.','.mt_rand(1, 6).','.self::UOMS[array_rand(self::UOMS)].','.mt_rand(1, 15);
        }

        return implode("\n", $lines);
    }

    private function unknownCustomerBody(array $itemCodes): string
    {
        $lines = ['S', 'C9'.mt_rand(900000, 999999)]; // implausible customer code
        foreach ($this->pickItems($itemCodes) as $code) {
            $lines[] = $code.','.mt_rand(1, 12).',pc';
        }

        return implode("\n", $lines);
    }

    private function badUomBody(array $custCodes, array $itemCodes): string
    {
        $lines = ['S', $custCodes[array_rand($custCodes)]];
        $lines[] = $itemCodes[array_rand($itemCodes)].',3,box'; // 'box' is not a valid UOM

        return implode("\n", $lines);
    }

    private function junkBody(): string
    {
        $samples = [
            'Good morning sir padeliver aq ngana 1box by 48',
            'Pa order po para bukas salamat',
            '3 bossing cheese 2 pinoy',
            'Dear valued subscriber your load is now 5.00',
        ];

        return $samples[array_rand($samples)];
    }

    /** @return string[] */
    private function pickItems(array $itemCodes): array
    {
        $n = mt_rand(1, 6);
        $picked = [];
        for ($i = 0; $i < $n; $i++) {
            $picked[] = $itemCodes[array_rand($itemCodes)];
        }

        return $picked;
    }

    private function resolveOutPath(): string
    {
        $out = (string) $this->option('out');
        if (! str_starts_with($out, '/')) {
            $out = base_path($out);
        }
        $dir = dirname($out);
        if (! is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        return $out;
    }
}
