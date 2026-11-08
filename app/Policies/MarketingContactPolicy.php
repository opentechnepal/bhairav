<?php

declare(strict_types=1);

namespace App\Policies;

use App\Models\MarketingContact;
use Illuminate\Auth\Access\HandlesAuthorization;
use Illuminate\Foundation\Auth\User as AuthUser;

class MarketingContactPolicy
{
    use HandlesAuthorization;

    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:MarketingContact');
    }

    public function view(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('View:MarketingContact');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:MarketingContact');
    }

    public function update(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('Update:MarketingContact');
    }

    public function delete(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('Delete:MarketingContact');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:MarketingContact');
    }

    public function restore(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('Restore:MarketingContact');
    }

    public function forceDelete(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('ForceDelete:MarketingContact');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:MarketingContact');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:MarketingContact');
    }

    public function replicate(AuthUser $authUser, MarketingContact $marketingContact): bool
    {
        return $authUser->can('Replicate:MarketingContact');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:MarketingContact');
    }
}
