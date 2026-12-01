<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

use function Laravel\Prompts\confirm;
use function Laravel\Prompts\password;
use function Laravel\Prompts\text;

/**
 * Crée l'unique compte de CreatorOS, ou réinitialise son mot de passe.
 * Le mot de passe est toujours saisi de façon masquée (jamais en argument, pour ne pas finir dans l'historique du shell).
 */
class CreateUserCommand extends Command
{
    protected $signature = 'creatoros:user';

    protected $description = 'Crée le compte CreatorOS ou réinitialise son mot de passe';

    public function handle(): int
    {
        $user = User::query()->first();

        if ($user !== null) {
            $this->components->info("Un compte existe déjà : {$user->email}");

            if (! confirm('Réinitialiser son mot de passe ?', default: false)) {
                return self::SUCCESS;
            }

            $user->update(['password' => $this->askPassword()]);
            $this->components->info('Mot de passe mis à jour.');

            return self::SUCCESS;
        }

        $name = text('Nom', required: true);
        $email = text(
            'Adresse email (identifiant de connexion)',
            required: true,
            validate: fn (string $value): ?string => Validator::make(['email' => $value], ['email' => 'email'])->fails()
                ? 'Adresse email invalide.'
                : null,
        );

        User::query()->create([
            'name' => $name,
            'email' => $email,
            'password' => $this->askPassword(),
        ]);

        $this->components->info("Compte créé pour {$email}.");

        return self::SUCCESS;
    }

    private function askPassword(): string
    {
        $value = password(
            'Mot de passe (12 caractères minimum)',
            required: true,
            validate: fn (string $value): ?string => mb_strlen($value) < 12 ? 'Au moins 12 caractères.' : null,
        );

        $confirmation = password('Confirmer le mot de passe', required: true);

        if ($value !== $confirmation) {
            $this->components->error('Les mots de passe ne correspondent pas.');

            return $this->askPassword();
        }

        return $value;
    }
}
