<?php

namespace App\Utils;

final class ReferenceGenerator
{
    public const DATE_ELEMENTS = [
        'year',
        'fullyear',
        'month',
        'day',
        'hours',
        'minutes',
        'seconds',
        'randomNumber'
    ];

    public static function generate(int $randomLength = 2, string ...$elements): string
    {
        $now = new \DateTimeImmutable();
        $map = [
            'year' => $now->format('y'),
            'fullyear' => $now->format('Y'),
            'month' => $now->format('m'),
            'day' => $now->format('d'),
            'hours' => $now->format('H'),
            'minutes' => $now->format('i'),
            'seconds' => $now->format('s'),
            'randomNumber' => str_pad(
                strval(random_int(0, (int)pow(10, $randomLength) - 1)),
                $randomLength,
                '0',
                STR_PAD_LEFT
            ),
        ];

        $referenceParts = [];

        foreach ($elements as $element) {
            if (!in_array($element, self::DATE_ELEMENTS)) {
                throw new \InvalidArgumentException("Invalid date element: $element");
            }
            $referenceParts[] = $map[$element];
        }

        return implode('', $referenceParts);
    }
}
