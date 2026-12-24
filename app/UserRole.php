<?php

namespace App;

enum UserRole: string
{
    case User = 'user';
    case Teacher = 'teacher';
    case Admin = 'admin';
}
