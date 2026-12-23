<?php

function generatePort($digits = 4, $type = 'api')
{
    $ranges = [
        'api' => [1111, 2222],
        'winbox' => [3333, 4444],
        'web' => [5555, 6666],
    ];

    if (! isset($ranges[$type])) {
        throw new InvalidArgumentException("Tipe port tidak dikenal: {$type}");
    }

    [$min, $max] = $ranges[$type];

    return (string) random_int($min, $max);
}
