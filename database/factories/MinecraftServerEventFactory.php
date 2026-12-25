<?php

namespace Database\Factories;

use App\Domains\MinecraftEventBus\Data\ServerEventType;
use App\Models\MinecraftServerEvent;
use App\Models\Server;

class MinecraftServerEventFactory extends Factory
{
    /**
     * The name of the factory's corresponding model.
     *
     * @var string
     */
    protected $model = MinecraftServerEvent::class;

    /**
     * Define the model's default state.
     *
     * @return array
     */
    public function definition()
    {
        return [
            'server_id' => Server::factory(),
            'type' => ServerEventType::CONFIG_CHANGED,
            'key' => null,
            'payload' => null,
            'expires_at' => now()->addDay(),
        ];
    }
}
