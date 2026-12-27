<?php

namespace App\Enums\General;

enum UserRole: string
{
    case User = 'user';
    case Teacher = 'teacher';
    case Admin = 'admin';
}
