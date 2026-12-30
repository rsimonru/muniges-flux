<?php

namespace App\Classes;

class VatNumber
{

    public static function calculateNIF($value)
    {
        if (length($value) < 8) {
            return $value;
        }
        $letters = 'TRWAGMYFPDXBNJZSQVHLCKE';
        $value = strtoupper($value);
        $value = preg_replace('/[^0-9]/', '', $value);
        return $value . $letters[(substr($value, 0, 8) % 23)];
    }

}
