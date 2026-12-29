<?php

// 将徽章背景限定为纯色或有序的两至四色，任何 CSS 均由前端生成。
namespace FoF\Badges;

final class BadgeBackground
{
    public const PATTERN = '/\A(?:#(?:[a-f0-9]{3}|[a-f0-9]{6})|[HV](?:\|#[a-f0-9]{6}){2,4})\z/i';

    public static function normalize(mixed $value): ?string
    {
        if (!is_string($value) || !preg_match(self::PATTERN, $value)) {
            return null;
        }

        $value = strtoupper($value);
        if (strlen($value) === 4) {
            return '#'.$value[1].$value[1].$value[2].$value[2].$value[3].$value[3];
        }

        return $value;
    }

    /** @return array{backgroundColor: string, iconColor: string}|null */
    public static function gradient(?Badge $badge): ?array
    {
        $background = self::normalize($badge?->background_color);
        if ($background === null || $background[0] === '#') {
            return null;
        }

        return ['backgroundColor' => $background, 'iconColor' => $badge->icon_color ?? '#ffffff'];
    }
}
