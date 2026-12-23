<?php

function normalize_bd_phone(string $rawPhone): string
{
    $digits = preg_replace('/\D+/', '', $rawPhone) ?? '';

    if (strpos($digits, '880') === 0 && strlen($digits) === 13) {
        $digits = substr($digits, 2);
    }

    return $digits;
}

function is_valid_bd_phone(string $phone): bool
{
    return (bool)preg_match('/^01[3-9][0-9]{8}$/', $phone);
}