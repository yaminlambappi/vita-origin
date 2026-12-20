<?php

use App\Domain\Finance\JournalService;
use App\Domain\Quality\RecallService;
use App\Models\GlAccount;
use App\Models\Item;
use App\Models\Lot;
use App\Models\LotGenealogy;
use App\Models\User;
use Database\Seeders\OperationsDemoSeeder;

beforeEach(fn () => $this->seed(OperationsDemoSeeder::class));

it('traces supplier lot forward to finished goods for mock recall', function () {
    $pkg = Item::query()->where('sku', 'PKG-BOTTLE-500')->firstOrFail();
    $fg = Item::query()->where('sku', 'FG-WATER-500')->firstOrFail();

    $parent = Lot::query()->create([
        'item_id' => $pkg->id,
        'lot_number' => 'RECALL-PARENT',
        'status' => 'released',
    ]);
    $child = Lot::query()->create([
        'item_id' => $fg->id,
        'lot_number' => 'RECALL-CHILD',
        'status' => 'quarantine',
    ]);

    LotGenealogy::query()->create([
        'parent_lot_id' => $parent->id,
        'child_lot_id' => $child->id,
        'quantity' => 10,
    ]);

    $trace = app(RecallService::class)->trace($parent);
    expect($trace['downstream']->pluck('lot_number')->all())->toContain('RECALL-CHILD');

    $back = app(RecallService::class)->trace($child);
    expect($back['upstream']->pluck('lot_number')->all())->toContain('RECALL-PARENT');
});

it('posts only balanced journal entries', function () {
    $cash = GlAccount::query()->create(['code' => '1000', 'name' => 'Cash', 'account_type' => 'asset']);
    $sales = GlAccount::query()->create(['code' => '4000', 'name' => 'Sales', 'account_type' => 'revenue']);
    $user = User::factory()->superuser()->create();

    $entry = app(JournalService::class)->post([
        'entry_date' => now()->toDateString(),
        'memo' => 'Demo sale',
        'created_by' => $user->id,
        'idempotency_key' => 'je-1',
        'lines' => [
            ['gl_account_id' => $cash->id, 'debit' => 100, 'credit' => 0],
            ['gl_account_id' => $sales->id, 'debit' => 0, 'credit' => 100],
        ],
    ]);

    expect($entry->number)->toStartWith('JE')
        ->and($entry->lines)->toHaveCount(2);

    app(JournalService::class)->post([
        'entry_date' => now()->toDateString(),
        'lines' => [
            ['gl_account_id' => $cash->id, 'debit' => 50, 'credit' => 0],
            ['gl_account_id' => $sales->id, 'debit' => 0, 'credit' => 40],
        ],
    ]);
})->throws(RuntimeException::class, 'Journal entry is not balanced.');
