<?php

function e($value): string
{
    return htmlspecialchars((string) $value, ENT_QUOTES, 'UTF-8');
}

function js($value): string
{
    return json_encode($value, JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_INVALID_UTF8_SUBSTITUTE);
}

function view(string $name, array $data): never
{
    extract($data);
    header('Content-Type: text/html; charset=utf-8');
    require __DIR__ . "/../views/{$name}.php";
    exit;
}

function reply(int $status, array $body): never
{
    http_response_code($status);
    header('Content-Type: application/json');
    echo json_encode($body);
    exit;
}

function money(int|float $paise): string
{
    return '₹' . number_format($paise / 100, 2);
}
