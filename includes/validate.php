<?php
declare(strict_types=1);

function slugify(string $text): string {
    $text = strtolower(trim($text));
    $text = preg_replace('/[^a-z0-9]+/', '-', $text) ?? '';
    $text = trim($text, '-');
    return $text !== '' ? $text : 'item';
}

function is_valid_ph_phone(string $phone): bool {
    $cleaned = preg_replace('/[\s\-()]/', '', $phone) ?? '';
    return (bool)preg_match('/^(\+639|09)\d{9}$/', $cleaned);
}
