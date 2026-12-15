<?php

namespace App\Shared\Enums;

enum SettingValueType: string
{
    case StringValue = 'string';
    case Integer = 'integer';
    case Decimal = 'decimal';
    case Boolean = 'boolean';
    case ArrayValue = 'array';
    case ObjectValue = 'object';
    case NullValue = 'null';

    public static function values(): array
    {
        return array_column(self::cases(), 'value');
    }
}