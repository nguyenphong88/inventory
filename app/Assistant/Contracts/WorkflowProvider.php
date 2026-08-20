<?php

namespace App\Assistant\Contracts;

use App\Models\User;

interface WorkflowProvider
{
    /** @return array<int, array<string, mixed>> */
    public function workflows(User $user): array;
}
