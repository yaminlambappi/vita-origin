<?php

namespace App\Domain\Shared;

use App\Models\DocumentSequence;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentNumberGenerator
{
    public function next(string $key, string $prefix, int $padLength = 6): string
    {
        return DB::transaction(function () use ($key, $prefix, $padLength) {
            $sequence = DocumentSequence::query()->where('key', $key)->lockForUpdate()->first();

            if (! $sequence) {
                $sequence = DocumentSequence::query()->create([
                    'key' => $key,
                    'prefix' => $prefix,
                    'next_number' => 1,
                    'pad_length' => $padLength,
                ]);
                $sequence = DocumentSequence::query()->whereKey($sequence->id)->lockForUpdate()->firstOrFail();
            }

            $number = $sequence->next_number;
            if ($number < 1) {
                throw new RuntimeException("Invalid document sequence for [{$key}].");
            }

            $sequence->next_number = $number + 1;
            $sequence->save();

            return $sequence->prefix . str_pad((string) $number, $sequence->pad_length, '0', STR_PAD_LEFT);
        });
    }
}
