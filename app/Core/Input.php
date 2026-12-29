<?php

namespace App\Core;

use Fluxor\Core\Http\Request;

/**
 * Typed access to request input. A client can send any field as an array
 * (email[]=x) or, in JSON, as another type, so check before using a value.
 */
class Input
{
    /**
     * Return the field as text, or '' when it is missing or not text.
     */
    public static function string(Request $request, string $key): string
    {
        $value = $request->input($key);

        return is_string($value) || is_int($value) || is_float($value) ? (string) $value : '';
    }
}
