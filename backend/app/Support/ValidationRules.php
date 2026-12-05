<?php

namespace App\Support;

final class ValidationRules
{
    /** @return array<int, string> */
    public static function personName(int $max = 255): array
    {
        return ['string', 'min:2', "max:{$max}", 'regex:/^[\p{L}]+(?:[ \'-][\p{L}]+)*$/u'];
    }

    /** @return array<int, string> */
    public static function descriptiveText(int $max = 255, int $min = 1): array
    {
        return ['string', "min:{$min}", "max:{$max}", 'regex:/^[\p{L}0-9\s.,\-#()]+$/u'];
    }

    /** @return array<int, string> */
    public static function phone(): array
    {
        return ['string', 'regex:/^(?=.{7,20}$)(?=(?:\D*\d){7,15}\D*$)\+?[0-9]+(?:[ -][0-9]+)*$/'];
    }

    /** @return array<int, string> */
    public static function decimal(int $precision, int $scale = 2): array
    {
        $max = (10 ** ($precision - $scale)) - (10 ** (-$scale));

        return ['numeric', "decimal:0,{$scale}", "max:{$max}"];
    }

    /** @return array<int, string> */
    public static function coordinates(): array
    {
        return [
            'string',
            'regex:/^[+-]?(?:90(?:\.0+)?|(?:[1-8]?[0-9])(?:\.\d+)?),\s*[+-]?(?:180(?:\.0+)?|(?:1[0-7][0-9]|[1-9]?[0-9])(?:\.\d+)?)$/',
        ];
    }

    /** @return array<int, string> */
    public static function ruc(): array
    {
        return ['string', 'size:13', 'regex:/^[0-9]{10}001$/'];
    }
}
