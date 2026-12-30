<?php

use App\Models\User;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:make-admin {email} {--revoke : Remove admin privileges}', function (string $email) {
    $targetEmail = strtolower(trim($email));
    $user = User::query()->whereRaw('LOWER(email) = ?', [$targetEmail])->first();

    if (! $user) {
        $this->error("User with email [{$email}] not found.");

        return 1;
    }

    $grant = ! (bool) $this->option('revoke');
    $user->forceFill(['is_admin' => $grant])->save();

    $this->info($grant
        ? "Granted admin role to {$user->name} ({$user->email})."
        : "Revoked admin role from {$user->name} ({$user->email}).");

    return 0;
})->purpose('Grant or revoke database-backed admin privileges for a user by email');
