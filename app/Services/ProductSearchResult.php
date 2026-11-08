<?php

namespace App\Services;

use Illuminate\Database\Eloquent\Builder;

class ProductSearchResult
{
    public function __construct(
        public Builder $query,
        public string $mode = 'none',
        public string $search = '',
        public ?string $didYouMean = null,
    ) {}
}
