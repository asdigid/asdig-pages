<?php

namespace App\Installation;

use App\Models\User;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Hash;
use RuntimeException;

class FirstOwner
{
    /**
     * Create the owner and its CMS settings within the caller's transaction.
     */
    public static function create(Connection $connection, array $input): void
    {
        $settings = $connection->table('xkar_cms_settings');
        if ($connection->table('users')->exists() || $settings->where('key', 'admin_user_id')->exists()) {
            throw new RuntimeException('First-run setup requires a database without an existing account.');
        }

        $user = new User([
            'name' => $input['name'],
            'email' => $input['email'],
            'password' => Hash::make($input['password']),
        ]);
        $user->setConnection($connection->getName());
        $user->email_verified_at = now();
        $user->save();

        $connection->table('xkar_cms_settings')->insert(['key' => 'admin_user_id', 'value' => (string) $user->getKey()]);
        $connection->table('xkar_cms_owner_guard')->insert(['user_id' => $user->getKey()]);
    }
}
