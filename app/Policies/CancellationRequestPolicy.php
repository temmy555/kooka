<?php

declare(strict_types=1);

namespace App\Policies;

use Illuminate\Foundation\Auth\User as AuthUser;
use App\Models\CancellationRequest;
use Illuminate\Auth\Access\HandlesAuthorization;

class CancellationRequestPolicy
{
    use HandlesAuthorization;
    
    public function viewAny(AuthUser $authUser): bool
    {
        return $authUser->can('ViewAny:CancellationRequest');
    }

    public function view(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('View:CancellationRequest');
    }

    public function create(AuthUser $authUser): bool
    {
        return $authUser->can('Create:CancellationRequest');
    }

    public function update(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('Update:CancellationRequest');
    }

    public function delete(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('Delete:CancellationRequest');
    }

    public function deleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('DeleteAny:CancellationRequest');
    }

    public function restore(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('Restore:CancellationRequest');
    }

    public function forceDelete(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('ForceDelete:CancellationRequest');
    }

    public function forceDeleteAny(AuthUser $authUser): bool
    {
        return $authUser->can('ForceDeleteAny:CancellationRequest');
    }

    public function restoreAny(AuthUser $authUser): bool
    {
        return $authUser->can('RestoreAny:CancellationRequest');
    }

    public function replicate(AuthUser $authUser, CancellationRequest $cancellationRequest): bool
    {
        return $authUser->can('Replicate:CancellationRequest');
    }

    public function reorder(AuthUser $authUser): bool
    {
        return $authUser->can('Reorder:CancellationRequest');
    }

}