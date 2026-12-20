<?php

namespace App\Services\Content;

class SeedReport
{
    public ?string $snapshotPath = null;

    /** @var array<string, array<string, int>> */
    public array $tables = [];

    /** @var list<string> */
    public array $warnings = [];

    public function __construct(public readonly string $mode) {}

    public function bump(string $table, string $action): void
    {
        $this->tables[$table][$action] = ($this->tables[$table][$action] ?? 0) + 1;
    }

    public function warn(string $message): void
    {
        $this->warnings[] = $message;
    }

    public function changes(): int
    {
        $total = 0;
        foreach ($this->tables as $actions) {
            $total += ($actions['created'] ?? 0) + ($actions['updated'] ?? 0) + ($actions['deactivated'] ?? 0);
        }

        return $total;
    }

    public function markdown(): string
    {
        $lines = [
            '# Seed report',
            '',
            'Mode: ' . $this->mode,
            'Generated: ' . now()->toIso8601String(),
            'Changes: ' . $this->changes(),
            '',
        ];

        if ($this->snapshotPath) {
            $lines[] = 'Snapshot: `' . $this->snapshotPath . '`';
            $lines[] = '';
        }

        foreach ($this->tables as $table => $actions) {
            ksort($actions);
            $parts = [];
            foreach ($actions as $action => $count) {
                $parts[] = $action . ' ' . $count;
            }
            $lines[] = '- **' . $table . '**: ' . implode(', ', $parts);
        }

        if ($this->warnings !== []) {
            $lines[] = '';
            $lines[] = '## Warnings';
            $lines[] = '';
            foreach ($this->warnings as $warning) {
                $lines[] = '- ' . $warning;
            }
        }

        $lines[] = '';

        return implode("\n", $lines);
    }
}
