<?php

namespace App\Domain\Manufacturing;

use App\Models\Recipe;
use App\Models\RecipeComponent;
use App\Models\RecipeVersion;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;
use RuntimeException;

class RecipeService
{
    /**
     * @param  array{
     *   code: string,
     *   name: string,
     *   output_item_id: int,
     *   notes?: ?string,
     *   batch_size: numeric,
     *   batch_uom_id: int,
     *   expected_yield_percent?: ?numeric,
     *   components: list<array{item_id:int,uom_id:int,quantity:numeric,scrap_percent?:numeric,is_critical?:bool,notes?:?string}>
     * }  $data
     */
    public function createWithDraftVersion(array $data): Recipe
    {
        if (empty($data['components'])) {
            throw new InvalidArgumentException('Recipe requires at least one component.');
        }

        return DB::transaction(function () use ($data) {
            $recipe = Recipe::query()->create([
                'code' => $data['code'],
                'name' => $data['name'],
                'output_item_id' => $data['output_item_id'],
                'status' => 'draft',
                'notes' => $data['notes'] ?? null,
                'is_confidential' => true,
            ]);

            $version = RecipeVersion::query()->create([
                'recipe_id' => $recipe->id,
                'version_no' => 1,
                'status' => 'draft',
                'batch_size' => $this->decimal($data['batch_size']),
                'batch_uom_id' => $data['batch_uom_id'],
                'expected_yield_percent' => isset($data['expected_yield_percent'])
                    ? $this->decimal($data['expected_yield_percent'], 4)
                    : null,
            ]);

            foreach (array_values($data['components']) as $i => $component) {
                RecipeComponent::query()->create([
                    'recipe_version_id' => $version->id,
                    'item_id' => $component['item_id'],
                    'uom_id' => $component['uom_id'],
                    'line_no' => $i + 1,
                    'quantity' => $this->decimal($component['quantity']),
                    'scrap_percent' => $this->decimal($component['scrap_percent'] ?? 0, 4),
                    'is_critical' => (bool) ($component['is_critical'] ?? false),
                    'notes' => $component['notes'] ?? null,
                ]);
            }

            return $recipe->load('versions.components');
        });
    }

    public function approveVersion(RecipeVersion $version, int $approverId): RecipeVersion
    {
        return DB::transaction(function () use ($version, $approverId) {
            $locked = RecipeVersion::query()->with('components')->whereKey($version->id)->lockForUpdate()->firstOrFail();
            if ($locked->status !== 'draft' && $locked->status !== 'review') {
                throw new RuntimeException('Only draft/review recipe versions can be approved.');
            }
            if ($locked->components->isEmpty()) {
                throw new RuntimeException('Cannot approve a recipe version without components.');
            }

            $locked->status = 'effective';
            $locked->approved_by = $approverId;
            $locked->approved_at = now();
            $locked->effective_from = $locked->effective_from ?? now()->toDateString();
            $locked->snapshot = [
                'batch_size' => (string) $locked->batch_size,
                'components' => $locked->components->map(fn ($c) => $c->only([
                    'item_id', 'uom_id', 'line_no', 'quantity', 'scrap_percent', 'is_critical',
                ]))->all(),
            ];
            $locked->save();

            $recipe = Recipe::query()->whereKey($locked->recipe_id)->lockForUpdate()->firstOrFail();
            $recipe->status = 'effective';
            $recipe->save();

            return $locked;
        });
    }

    private function decimal(mixed $value, int $scale = 6): string
    {
        if (! is_numeric($value)) {
            throw new InvalidArgumentException('Numeric value required.');
        }

        return number_format((float) $value, $scale, '.', '');
    }
}
