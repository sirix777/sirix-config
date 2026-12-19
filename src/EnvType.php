<?php

declare(strict_types=1);

namespace Sirix\Config;

enum EnvType: string
{
    case Int    = 'int';
    case Float  = 'float';
    case String = 'string';
    case Bool   = 'bool';
    case Array  = 'array';
    case List   = 'list';
}
