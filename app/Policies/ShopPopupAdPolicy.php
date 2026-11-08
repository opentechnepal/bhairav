<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShopPopupAd;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ShopPopupAdPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShopPopupAd');
    }

    public function view(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('View:ShopPopupAd');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShopPopupAd');
    }

    public function update(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('Update:ShopPopupAd');
    }

    public function delete(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('Delete:ShopPopupAd');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShopPopupAd');
    }

    public function restore(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('Restore:ShopPopupAd');
    }

    public function forceDelete(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('ForceDelete:ShopPopupAd');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ShopPopupAd');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ShopPopupAd');
    }

    public function replicate(AuthUser $authUser, ShopPopupAd $shopPopupAd): bool
    {
        return $authUser->can('Replicate:ShopPopupAd');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShopPopupAd');
    }
}
