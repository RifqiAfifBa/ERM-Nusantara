<?php

use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

Broadcast::channel('patient-queue.{nik}', function (User $user, string $nik): bool {
    return $user->isPasien() && $user->is_active && $user->nik === $nik;
});
