<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\PriceOverride;
use Illuminate\Auth\Access\HandlesAuthorization;

class PriceOverridePolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:PriceOverride');
    }

    public function view(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('View:PriceOverride');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:PriceOverride');
    }

    public function update(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('Update:PriceOverride');
    }

    public function delete(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('Delete:PriceOverride');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:PriceOverride');
    }

    public function restore(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('Restore:PriceOverride');
    }

    public function forceDelete(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('ForceDelete:PriceOverride');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:PriceOverride');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:PriceOverride');
    }

    public function replicate(AuthUser $authUser, PriceOverride $priceOverride): bool
    {
        return $authUser->can('Replicate:PriceOverride');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:PriceOverride');
    }

}