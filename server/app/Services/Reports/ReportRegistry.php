<?php

namespace App\Services\Reports;

use RuntimeException;

/**
 * Loads the report definitions from storage/app/reports/registry.json — the single
 * source of truth for what reports exist, how they're built, and how they render.
 * For prototyping this is a flat JSON file; it could later move to a DB table with
 * the same shape.
 */
class ReportRegistry
{
    /** @var array<string, array<string, mixed>>|null  slug => definition */
    private ?array $definitions = null;

    public function __construct(private readonly string $path) {}

    /** @return array<int, array<string, mixed>> all definitions, registry order */
    public function all(): array
    {
        return array_values($this->load());
    }

    /** @return array<string, mixed>|null */
    public function find(string $slug): ?array
    {
        return $this->load()[$slug] ?? null;
    }

    public function has(string $slug): bool
    {
        return isset($this->load()[$slug]);
    }

    /** @return array<string, array<string, mixed>> */
    private function load(): array
    {
        if ($this->definitions !== null) {
            return $this->definitions;
        }

        if (! is_file($this->path)) {
            throw new RuntimeException("Report registry not found at {$this->path}");
        }

        $decoded = json_decode((string) file_get_contents($this->path), true);
        if (! is_array($decoded)) {
            throw new RuntimeException("Report registry is not valid JSON: {$this->path}");
        }

        $this->definitions = [];
        foreach ($decoded as $def) {
            if (empty($def['slug']) || empty($def['builder'])) {
                throw new RuntimeException('Report definition missing required slug/builder: '.json_encode($def));
            }
            $this->definitions[$def['slug']] = $def;
        }

        return $this->definitions;
    }
}
