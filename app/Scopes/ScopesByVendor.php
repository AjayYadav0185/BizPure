<?php

namespace App\Scopes;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Scope;

/**
 * Scopes all queries to the authenticated user's vendor_id for strict multi-tenancy.
 * When no user is authenticated (e.g. public customer portal by token), no scope is applied.
 */
class ScopesByVendor implements Scope
{
    public function apply(Builder $builder, Model $model): void
    {
        $vendorId = vendorId();

        if ($vendorId !== null) {
            $builder->where($builder->getModel()->getTable().'.vendor_id', $vendorId);
        }
    }
}
