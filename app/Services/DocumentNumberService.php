<?php

namespace App\Services;

use App\Models\PracticeCounter;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class DocumentNumberService
{
    public function generate(string $key): string
    {
        return DB::transaction(function () use ($key) {

            $counter = PracticeCounter::query()
                ->where('key', $key)
                ->lockForUpdate()
                ->first();

            if (! $counter) {
                throw new RuntimeException(
                    "Counter [{$key}] is not configured."
                );
            }

            $counter->current_value++;
            $counter->save();

            $number = str_pad(
                (string) $counter->current_value,
                $counter->padding,
                '0',
                STR_PAD_LEFT
            );

            return $counter->prefix
                ? $counter->prefix.'-'.$number
                : $number;
        }, 5);
    }
}
