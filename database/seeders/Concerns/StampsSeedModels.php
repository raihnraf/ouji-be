<?php

namespace Database\Seeders\Concerns;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Carbon;

trait StampsSeedModels
{
    protected function stamp(Model $model, Carbon $createdAt, ?Carbon $updatedAt = null): void
    {
        $model->timestamps = false;
        $model->forceFill([
            'created_at' => $createdAt,
            'updated_at' => $updatedAt ?? $createdAt,
        ])->saveQuietly();
        $model->timestamps = true;
    }
}
