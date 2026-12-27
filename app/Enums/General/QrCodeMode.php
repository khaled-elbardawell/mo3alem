<?php

namespace App\Enums\General;

enum QrCodeMode: string
{
    case Static = 'static';
    case Dynamic = 'dynamic';
}
