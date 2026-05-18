<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            // bcrypt users (4)
            ['name' => 'Alice Admin',    'email' => 'alice@6ammart.com',   'password' => 'Password1!', 'algo' => 'bcrypt',     'realm' => 'admin'],
            ['name' => 'Bob Vendor',     'email' => 'bob@6ammart.com',     'password' => 'Password2!', 'algo' => 'bcrypt',     'realm' => 'vendor'],
            ['name' => 'Carol Customer', 'email' => 'carol@6ammart.com',   'password' => 'Password3!', 'algo' => 'bcrypt',     'realm' => 'customer'],
            ['name' => 'Dave Delivery',  'email' => 'dave@6ammart.com',    'password' => 'Password4!', 'algo' => 'bcrypt',     'realm' => 'delivery'],
            // argon2id users (4)
            ['name' => 'Eve Customer',   'email' => 'eve@6ammart.com',     'password' => 'Password5!', 'algo' => 'argon2id',   'realm' => 'customer'],
            ['name' => 'Frank Vendor',   'email' => 'frank@6ammart.com',   'password' => 'Password6!', 'algo' => 'argon2id',   'realm' => 'vendor'],
            ['name' => 'Grace Admin',    'email' => 'grace@6ammart.com',   'password' => 'Password7!', 'algo' => 'argon2id',   'realm' => 'admin'],
            ['name' => 'Hank Delivery',  'email' => 'hank@6ammart.com',    'password' => 'Password8!', 'algo' => 'argon2id',   'realm' => 'delivery'],
            // sha1-legacy users (2)
            ['name' => 'Iris Legacy',    'email' => 'iris@6ammart.com',    'password' => 'Password9!', 'algo' => 'sha1-legacy', 'realm' => 'customer'],
            ['name' => 'Jack Legacy',    'email' => 'jack@6ammart.com',    'password' => 'Password10!','algo' => 'sha1-legacy', 'realm' => 'customer'],
        ];

        foreach ($users as $u) {
            $hash = match ($u['algo']) {
                'bcrypt'     => password_hash($u['password'], PASSWORD_BCRYPT),
                'argon2id'   => password_hash($u['password'], PASSWORD_ARGON2ID),
                'sha1-legacy' => sha1($u['password']),
            };

            User::updateOrCreate(
                ['email' => $u['email']],
                [
                    'name'             => $u['name'],
                    'password_hash'    => $hash,
                    'legacy_hash_algo' => $u['algo'],
                    'realm'            => $u['realm'],
                ]
            );
        }
    }
}
