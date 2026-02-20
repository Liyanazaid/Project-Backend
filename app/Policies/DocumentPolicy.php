<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class DocumentPolicy
{
    /**
     * Determine whether the user can view any models.
     */
    public function create(User $user): bool
    {
        return in_array($user->role,['admin','manager']);
    }

    public function update(User $user, Document $document):bool{
        if ($user->role === 'admin') return true;

        return $user->role === 'manager' && $user->id === $document->user_id;
    }

    public function delete(User $user, Document $document): bool {
        if ($user->role === 'admin') return true;

        return $user->role === 'manager' && $user->id === $document->user_id;
    }
    
    public function forceDelete(User $user, Document $document): bool
    {
        return false;
    }
}
