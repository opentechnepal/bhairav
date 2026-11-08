<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\ShopHeroSlide;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class ShopHeroSlidePolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:ShopHeroSlide');
    }

    public function view(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('View:ShopHeroSlide');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:ShopHeroSlide');
    }

    public function update(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('Update:ShopHeroSlide');
    }

    public function delete(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('Delete:ShopHeroSlide');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:ShopHeroSlide');
    }

    public function restore(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('Restore:ShopHeroSlide');
    }

    public function forceDelete(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('ForceDelete:ShopHeroSlide');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:ShopHeroSlide');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:ShopHeroSlide');
    }

    public function replicate(AuthUser $authUser, ShopHeroSlide $shopHeroSlide): bool
    {
        return $authUser->can('Replicate:ShopHeroSlide');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:ShopHeroSlide');
    }
}
