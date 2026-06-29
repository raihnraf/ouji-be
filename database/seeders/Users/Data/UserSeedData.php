<?php

namespace Database\Seeders\Users\Data;

class UserSeedData
{
    /**
     * @return array<int, array{name: string, email: string}>
     */
    public static function users(): array
    {
        return [
            ['name' => 'OujiLogix Admin', 'email' => 'admin@oujilogix.test'],
            ['name' => 'Raka Pratama', 'email' => 'warehouse@oujilogix.test'],
            ['name' => 'Citra Lestari', 'email' => 'ops@oujilogix.test'],
        ];
    }
}
