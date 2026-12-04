<?php

namespace App\Support;

use Illuminate\Support\Str;

class DocNo
{
    /** Contoh: MSK-20261201-7QK2X */
    public static function make(string $prefix): string
    {
        return $prefix.'-'.now()->format('Ymd').'-'.Str::upper(Str::random(5));
    }
}
