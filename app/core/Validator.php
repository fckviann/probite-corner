<?php
declare(strict_types=1);

final class Validator
{
    public static function normalizeWhatsapp(?string $input): ?string
    {
        if ($input === null) {
            return null;
        }
        $clean = preg_replace('/[\s\-\(\)\.]+/', '', trim($input)) ?? '';
        if ($clean === '') {
            return null;
        }
        if (str_starts_with($clean, '+628')) {
            $clean = substr($clean, 1);
        }
        return $clean;
    }

    public static function isValidWhatsapp(?string $normalized): bool
    {
        if ($normalized === null || $normalized === '') {
            return true;
        }
        return (bool) preg_match('/^(08|628)[0-9]{8,13}$/', $normalized);
    }

    public static function isExternalUrl(string $value): bool
    {
        $v = trim($value);
        return (bool) preg_match('#^(https?:)?//#i', $v) || str_starts_with(strtolower($v), 'data:');
    }

    public static function isValidDate(?string $date): bool
    {
        if ($date === null || !preg_match('/^\d{4}-\d{2}-\d{2}$/', $date)) {
            return false;
        }
        $dt = DateTimeImmutable::createFromFormat('Y-m-d', $date);
        return $dt !== false && $dt->format('Y-m-d') === $date;
    }
}
