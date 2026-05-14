<?php

namespace App\Policies;

use App\Models\LabourDocument;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class LabourDocumentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can view the model.
     */
    public function view(User $user, LabourDocument $LabourDocument): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can create models.
     */
    public function create(User $user): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can update the model.
     */
    public function update(User $user, LabourDocument $LabourDocument): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can delete the model.
     */
    public function delete(User $user, LabourDocument $LabourDocument): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can restore the model.
     */
    public function restore(User $user, LabourDocument $LabourDocument): bool
    {
        return $user->hasPermission('manage_documents');
    }

    /**
     * Determine whether the user can permanently delete the model.
     */
    public function forceDelete(User $user, LabourDocument $LabourDocument): bool
    {
        return $user->hasPermission('manage_documents');
    }
}
