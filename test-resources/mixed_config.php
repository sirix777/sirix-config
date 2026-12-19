<?php

declare(strict_types=1);

return [
    'CLOSURE' => static fn (): string => 'foo',
    'NESTED' => ['a' => ['b' => 1]],
    5 => 'numeric_key',
    'FLAGS' => [true, false, 1, 'foo'],
];
