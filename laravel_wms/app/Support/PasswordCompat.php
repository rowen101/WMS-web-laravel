<?php

namespace App\Support;

use App\Models\Core\User;
use Illuminate\Support\Facades\Hash;

class PasswordCompat
{
    public static function verifyAndUpgrade(User $user, string $plain): bool
    {
        $stored = (string) $user->password;
        $info = password_get_info($stored);

        if (($info['algo'] ?? 0) === 0) {
            if (!hash_equals($stored, $plain)) {
                return false;
            }
        } else {
            if (!password_verify($plain, $stored)) {
                return false;
            }
        }

        $shouldRehash = true;
        try {
            $shouldRehash = Hash::needsRehash($stored);
        } catch (\Throwable $e) {
            $shouldRehash = true;
        }

        if ($shouldRehash || ($info['algo'] ?? 0) === 0) {
            $user->password = Hash::make($plain);
            $user->save();
        }

        return true;
    }
}

