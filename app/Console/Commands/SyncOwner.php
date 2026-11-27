<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Validator;

/**
 * Makes the one account match OWNER_NAME, OWNER_EMAIL and
 * OWNER_PASSWORD_HASH. Creates it when the database has no user, updates it
 * otherwise, never creates a second one, and leaves two-factor settings
 * alone. See docs/decisions/0004-owner-account-from-settings.md.
 */
#[Signature('fingerprint:owner')]
#[Description('Create or update the one account from the OWNER_* settings')]
class SyncOwner extends Command
{
    public function handle(): int
    {
        /** @var array{name: mixed, email: mixed, password_hash: mixed} $owner */
        $owner = config('fingerprint.owner');

        $name = trim((string) $owner['name']);
        $email = strtolower(trim((string) $owner['email']));
        $hash = (string) $owner['password_hash'];

        $validator = Validator::make(
            ['name' => $name, 'email' => $email, 'hash' => $hash],
            [
                'name' => ['required', 'string', 'max:255'],
                'email' => ['required', 'email', 'max:255'],
                'hash' => ['required', 'string'],
            ],
            attributes: ['name' => 'OWNER_NAME', 'email' => 'OWNER_EMAIL', 'hash' => 'OWNER_PASSWORD_HASH'],
        );

        if ($validator->fails()) {
            foreach ($validator->errors()->all() as $error) {
                $this->error($error);
            }

            return self::FAILURE;
        }

        // A plain-text password here would be hashed silently by the model's
        // cast and end up working, which is exactly what must not happen.
        if (! $this->isUsableBcryptHash($hash)) {
            $this->error('OWNER_PASSWORD_HASH must be a bcrypt hash with at most '.config('hashing.bcrypt.rounds').' rounds, not a password.');

            return self::FAILURE;
        }

        if (User::query()->count() > 1) {
            $this->error('There is more than one user; Fingerprint expects exactly one. Nothing was changed.');

            return self::FAILURE;
        }

        $user = User::query()->first() ?? new User;
        $created = ! $user->exists;

        $user->forceFill([
            'name' => $name,
            'email' => $email,
            'password' => $hash,
            'email_verified_at' => $user->email_verified_at ?? now(),
        ]);

        $changed = $user->isDirty();
        $user->save();

        $this->info(match (true) {
            $created => 'Owner account created.',
            $changed => 'Owner account updated.',
            default => 'Owner account already up to date.',
        });

        return self::SUCCESS;
    }

    /**
     * The same test the model's `hashed` cast applies before it accepts a
     * pre-hashed value: bcrypt, at no more rounds than the app is set to.
     */
    private function isUsableBcryptHash(string $hash): bool
    {
        $info = password_get_info($hash);
        $cost = $info['options']['cost'] ?? null;

        return $info['algoName'] === 'bcrypt'
            && is_int($cost)
            && $cost <= (int) config('hashing.bcrypt.rounds');
    }
}
