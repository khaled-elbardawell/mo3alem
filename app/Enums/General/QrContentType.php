<?php

namespace App\Enums\General;

enum QrContentType: string
{
    case Url = 'url';
    case Text = 'text';
    case Wifi = 'wifi';
}
