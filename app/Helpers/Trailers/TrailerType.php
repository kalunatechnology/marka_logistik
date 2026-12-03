<?php

namespace App\Helpers\Trailers;

class TrailerType
{
    public static function getTypes()
    {
        return [
            'semi-trailer' => 'Semi Trailer',
            'tansya' => 'Tansya',
            'single-carrier' => 'Single Carrier',
            'triple-carrier' => 'Triple Carrier',
        ];
    }

    public static function getType($type)
    {
        $types = self::getTypes();

        return $types[$type];
    }
}
