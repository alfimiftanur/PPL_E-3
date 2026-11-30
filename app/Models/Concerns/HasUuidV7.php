<?php

namespace App\Models\Concerns;

use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Support\Str;

/**
 * Mengisi primary key UUID v7 secara otomatis memakai HasUuids bawaan Laravel
 * dan menjamin generator selalu menghasilkan UUID versi 7.
 */
trait HasUuidV7
{
    use HasUuids;

    public function newUniqueId(): string
    {
        return (string) Str::uuid7();
    }
}
