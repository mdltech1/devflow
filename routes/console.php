<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('user:admin {email} {--revoke}', function (string $email) {
    $user = \App\Models\User::where('email', $email)->first();

    if (!$user) {
        $this->error("Aucun utilisateur avec l'email {$email}.");
        return 1;
    }

    $user->forceFill(['is_admin' => !$this->option('revoke')])->save();
    $this->info("{$user->name} : ".($user->is_admin ? 'administrateur' : 'utilisateur standard').'.');
})->purpose('Donner (ou retirer avec --revoke) les droits de modération');
