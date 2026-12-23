<?php

namespace App\Domains\MinecraftCommands\Data;

enum CommandExecutionOutcome: string
{
    case SUCCESS = 'success';
    case FAILURE = 'failure';
    case UNKNOWN = 'unknown';
}
