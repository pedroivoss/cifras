<?php

namespace App\Policies;

use App\Models\Tag;
use App\Models\User;

/** Todos veem as tags; criar, editar e excluir é só de administradores (quem cadastra músicas só escolhe). */
class TagPolicy
{
    public function view(User $user, Tag $model): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->is_admin;
    }

    public function update(User $user, Tag $model): bool
    {
        return $user->is_admin;
    }

    public function delete(User $user, Tag $model): bool
    {
        return $user->is_admin;
    }
}
