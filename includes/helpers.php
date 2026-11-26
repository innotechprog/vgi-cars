<?php

function json_response(array $payload, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($payload);
    exit;
}

function h(?string $value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function ensure_dir(string $path): void
{
    if (!is_dir($path)) {
        mkdir($path, 0755, true);
    }
}

function normalize_image_path(?string $path): ?string
{
    if (!$path) {
        return null;
    }

    if (preg_match('/^https?:\/\//i', $path)) {
        return $path;
    }

    return ltrim(str_replace('\\', '/', $path), '/');
}

/**
 * Normalize a phone number for wa.me links (digits only, with country code).
 * Converts SA local numbers like 0789796523 to 27789796523.
 */
function whatsapp_number(?string $phone, string $default = '27789796523'): string
{
    $digits = preg_replace('/\D+/', '', (string) $phone);
    if ($digits === null || $digits === '') {
        return $default;
    }

    if (strpos($digits, '00') === 0) {
        $digits = substr($digits, 2);
    }

    if ($digits !== '' && $digits[0] === '0') {
        $digits = '27' . substr($digits, 1);
    }

    // Bare SA mobile without leading 0 (9 digits).
    if (preg_match('/^[6-8]\d{8}$/', $digits)) {
        $digits = '27' . $digits;
    }

    return $digits !== '' ? $digits : $default;
}
