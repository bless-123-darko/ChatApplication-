<?php
/**
 * Phone normalization and validation
 */

function normalizePhone(string $input): string {
    $digits = preg_replace('/\D/', '', $input);
    return $digits;
}

function validatePhoneLength(string $normalized): bool {
    $len = strlen($normalized);
    return $len >= 10 && $len <= 15;
}

function isValidPhone(string $input): bool {
    return validatePhoneLength(normalizePhone($input));
}
