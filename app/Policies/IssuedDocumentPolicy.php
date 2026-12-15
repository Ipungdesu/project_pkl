<?php

namespace App\Policies;

use App\Models\InternPlacement;
use App\Models\IssuedDocument;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;

class IssuedDocumentPolicy
{
    public function manage(User $user): bool
    {
        return $user->status === 'active' && $user->isAdmin();
    }

    public function viewAny(User $user): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            return false;
        }

        return InternPlacement::query()
            ->whereHas('application', fn (Builder $query) => $query->where('applicant_id', $user->getKey()))
            ->exists();
    }

    public function view(User $user, IssuedDocument $issuedDocument): bool
    {
        if ($user->status !== 'active') {
            return false;
        }

        if ($user->isAdmin()) {
            return true;
        }

        if ($user->isOperator()) {
            return false;
        }

        $issuedDocument->loadMissing('placement.application');

        return (int) $issuedDocument->placement?->application?->applicant_id === (int) $user->getKey()
            && $issuedDocument->isVisibleToIntern();
    }
}
