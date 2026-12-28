<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;

class SetAdmin extends Command
{
    protected $signature = 'user:admin {email} {--revoke : Retirer les droits}';

    protected $description = 'Donner ou retirer les droits de modération';

    public function handle(): int
    {
        $user = User::firstWhere('email', $this->argument('email'));

        if (! $user) {
            $this->error('Aucun utilisateur avec cet email.');

            return self::FAILURE;
        }

        $user->forceFill(['is_admin' => ! $this->option('revoke')])->save();
        $this->info($user->name.' : '.($user->is_admin ? 'administrateur' : 'utilisateur standard').'.');

        return self::SUCCESS;
    }
}
