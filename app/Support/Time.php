<?php

namespace App\Support;

use Carbon\Carbon;

class Time
{
    public const ZONE = 'Asia/Yekaterinburg';

    public static function utc(?string $value): ?Carbon
    {
        return $value ? Carbon::parse($value, self::ZONE)->utc() : null;
    }

    public static function display($value): string
    {
        return $value ? $value->copy()->timezone(self::ZONE)->format('d.m.Y H:i') : '—';
    }

    public static function input($value): string
    {
        return $value ? $value->copy()->timezone(self::ZONE)->format('Y-m-d\TH:i') : '';
    }
}
