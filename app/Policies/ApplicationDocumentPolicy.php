<?php

namespace App\Policies;

use App\Models\ApplicationDocument;
use App\Models\User;

class ApplicationDocumentPolicy
{
    public function download(User $user, ApplicationDocument $applicationDocument): bool
    {
        if ($user->status === 'suspended') {
            return false;
        }

        $applicationDocument->loadMissing('application');
        $application = $applicationDocument->application;

        if ($application === null) {
            return false;
        }

        return $user->isOperator()
            || $user->isAdmin()
            || (int) $application->applicant_id === (int) $user->getKey();
    }
}
