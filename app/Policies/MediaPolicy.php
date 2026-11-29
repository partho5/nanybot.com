<?php

namespace App\Policies;

use App\Models\Media;
use App\Models\User;

/**
 * Every signed-in author sees and reuses every file; only the uploader or an
 * admin may rename, describe or delete one. Auto-discovered by Laravel.
 */
class MediaPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return true;
    }

    public function update(User $user, Media $media): bool
    {
        return $user->isAdmin() || $media->uploaded_by === $user->id;
    }

    public function delete(User $user, Media $media): bool
    {
        return $this->update($user, $media);
    }
}
