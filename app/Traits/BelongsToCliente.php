<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

trait BelongsToCliente
{
    protected static function bootBelongsToCliente(): void
    {
        static::addGlobalScope('cliente', function (Builder $builder): void {
            if ($clienteId = session('cliente_id')) {
                $builder->where($builder->getModel()->qualifyColumn('cliente_id'), $clienteId);
            }
        });

        static::creating(function ($model): void {
            if (!$model->cliente_id && session('cliente_id')) {
                $model->cliente_id = session('cliente_id');
            }
        });
    }
}
