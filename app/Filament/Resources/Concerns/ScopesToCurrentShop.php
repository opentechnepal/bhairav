<?php

namespace App\Filament\Resources\Concerns;

use App\Support\ShopContext;
use Illuminate\Database\Eloquent\Builder;

trait ScopesToCurrentShop
{
    public static function getEloquentQuery(): Builder
    {
        $query = parent::getEloquentQuery();

        if (! static::shopScoped()) {
            return $query;
        }

        return $query->where(
            (new static::$model)->getTable().'.shop_id',
            app(ShopContext::class)->id(),
        );
    }

    protected static function shopScoped(): bool
    {
        return true;
    }
}
