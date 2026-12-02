<?php

namespace App\Policies;

use App\Models\Application;
use App\Models\User;
use Illuminate\Auth\Access\Response;

class ApplicationPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }

    public function view(User $user, Application $application): bool
    {
        return $user->isAdmin() || $application->user_id === $user->id;
    }

    public function updateStatus(User $user, Application $application): Response
    {
        if (! $user->isAdmin()) {
            return Response::deny();
        }

        if (! $application->canChangeStatus()) {
            return Response::deny('Lamaran ini dibatalkan oleh pelamar dan tidak dapat diubah.');
        }

        return Response::allow();
    }

    public function cancel(User $user, Application $application): bool
    {
        return $application->user_id === $user->id
            && $application->canChangeStatus()
            && $application->status === 'Diproses';
    }
}
