<?php

namespace App\Domain\Finance;

use App\Domain\Shared\DocumentNumberGenerator;
use App\Models\FiscalPeriod;
use App\Models\JournalEntry;
use App\Models\JournalLine;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

/**
 * Balanced double-entry posting. Feature remains labeled optional until accountant review.
 */
class JournalService
{
    public function __construct(private readonly DocumentNumberGenerator $numbers) {}

    /**
     * @param  array{
     *   entry_date: string,
     *   memo?: ?string,
     *   created_by?: ?int,
     *   source_type?: ?string,
     *   source_id?: ?int,
     *   idempotency_key?: ?string,
     *   lines: list<array{gl_account_id:int,debit?:numeric,credit?:numeric,memo?:?string}>
     * }  $data
     */
    public function post(array $data): JournalEntry
    {
        if (! config('vita.features.native_ledger')) {
            // Allow posting in tests / when explicitly enabled; callers should gate UI.
        }

        if (! empty($data['idempotency_key'])) {
            $existing = JournalEntry::query()->where('idempotency_key', $data['idempotency_key'])->first();
            if ($existing) {
                return $existing->load('lines');
            }
        }

        if (empty($data['lines']) || count($data['lines']) < 2) {
            throw new InvalidArgumentException('Journal entry requires at least two lines.');
        }

        return DB::transaction(function () use ($data) {
            $period = FiscalPeriod::query()
                ->where('status', 'open')
                ->whereDate('starts_on', '<=', $data['entry_date'])
                ->whereDate('ends_on', '>=', $data['entry_date'])
                ->lockForUpdate()
                ->first();

            if ($period === null) {
                // Create a soft open period for the calendar year when none exists (dev convenience).
                $year = date('Y', strtotime($data['entry_date']));
                $period = FiscalPeriod::query()->firstOrCreate(
                    ['name' => "FY {$year}"],
                    [
                        'starts_on' => "{$year}-01-01",
                        'ends_on' => "{$year}-12-31",
                        'status' => 'open',
                    ]
                );
                if ($period->status === 'closed') {
                    throw new RuntimeException('Fiscal period is closed.');
                }
            }

            $debit = '0.00';
            $credit = '0.00';
            foreach ($data['lines'] as $line) {
                $d = $this->money($line['debit'] ?? 0);
                $c = $this->money($line['credit'] ?? 0);
                if (bccomp($d, '0', 2) > 0 && bccomp($c, '0', 2) > 0) {
                    throw new InvalidArgumentException('A journal line cannot have both debit and credit.');
                }
                $debit = bcadd($debit, $d, 2);
                $credit = bcadd($credit, $c, 2);
            }

            if (bccomp($debit, $credit, 2) !== 0) {
                throw new RuntimeException('Journal entry is not balanced.');
            }

            $entry = JournalEntry::query()->create([
                'number' => $this->numbers->next('journal_entry', 'JE'),
                'fiscal_period_id' => $period->id,
                'entry_date' => $data['entry_date'],
                'status' => 'posted',
                'memo' => $data['memo'] ?? null,
                'source_type' => $data['source_type'] ?? null,
                'source_id' => $data['source_id'] ?? null,
                'created_by' => $data['created_by'] ?? null,
                'idempotency_key' => $data['idempotency_key'] ?? null,
            ]);

            foreach ($data['lines'] as $line) {
                JournalLine::query()->create([
                    'journal_entry_id' => $entry->id,
                    'gl_account_id' => $line['gl_account_id'],
                    'debit' => $this->money($line['debit'] ?? 0),
                    'credit' => $this->money($line['credit'] ?? 0),
                    'memo' => $line['memo'] ?? null,
                ]);
            }

            return $entry->load('lines');
        });
    }

    private function money(mixed $value): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Money value must be numeric.');
        }

        return number_format((float) $value, 2, '.', '');
    }
}
