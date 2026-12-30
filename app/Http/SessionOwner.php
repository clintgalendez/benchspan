<?php

declare(strict_types=1);

namespace App\Http;

use Illuminate\Http\Request;

final class SessionOwner
{
    public static function key(Request $request): string
    {
        return hash('sha256', $request->session()->getId());
    }
}
