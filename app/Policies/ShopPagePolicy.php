<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShopPage;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ShopPagePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShopPage');
    }

    public function view(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('View:ShopPage');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShopPage');
    }

    public function update(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('Update:ShopPage');
    }

    public function delete(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('Delete:ShopPage');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShopPage');
    }

    public function restore(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('Restore:ShopPage');
    }

    public function forceDelete(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('ForceDelete:ShopPage');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ShopPage');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ShopPage');
    }

    public function replicate(AuthUser $authUser, ShopPage $shopPage): bool
    {
        return $authUser->can('Replicate:ShopPage');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShopPage');
    }
}
