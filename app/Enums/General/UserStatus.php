<?php

namespace App\Enums\General;

enum UserStatus: string
{
    case Active = 'active';
    case Suspended = 'suspended';
}
