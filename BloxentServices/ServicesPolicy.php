<?php

namespace Paymenter\Extensions\Others\BloxentServices;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Paymenter\Extensions\Others\BloxentServices\Models\Reason;

class ServicesPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasPermission('admin.bxservices.view');
    }

    public function view(User $user): bool
    {
        return $this->viewAny($user);
    }

    public function create(User $user): bool
    {
        return $user->hasPermission('admin.bxservices.update');
    }

    public function update(User $user): bool
    {
        return $this->create($user);
    }

    /** Only reasons the shop wrote itself. Ours are turned off instead. */
    public function delete(User $user, Model $one): bool
    {
        return $one instanceof Reason && $one->key === null && $this->create($user);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }
}
