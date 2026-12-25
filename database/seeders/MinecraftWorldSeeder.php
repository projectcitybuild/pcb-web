<?php

namespace Database\Seeders;

use App\Models\MinecraftWorld;
use Illuminate\Database\Seeder;

class MinecraftWorldSeeder extends Seeder
{
    private const array NAMES = ['creative', 'survival', 'monarch'];

    public function run(): void
    {
        foreach (self::NAMES as $name) {
            if (MinecraftWorld::where('name', $name)->doesntExist()) {
                MinecraftWorld::factory()->create(['name' => $name]);
            }
        }
    }
}
