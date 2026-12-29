<?php
/**
 * HireSwipe — Validation Helpers (PDF Section 10)
 */

function val_email(string $email): ?string
{
    $email = trim($email);
    if ($email === '' || strlen($email) > 190 || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
        return __('err_email');
    }
    return null;
}

function val_phone(string $phone): ?string
{
    $digits = preg_replace('/[\s\-\+\(\)]/', '', trim($phone));
    if ($digits === '' || !ctype_digit($digits) || strlen($digits) < 7 || strlen($digits) > 15) {
        return __('err_phone');
    }
    return null;
}

function val_plain_text(string $value, string $fieldLabel, int $max = 255, bool $allowExtended = false): ?string
{
    $value = trim($value);
    if ($value === '') {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    if (mb_strlen($value) > $max) {
        return __('err_char_limit');
    }
    $pattern = $allowExtended
        ? '/^[A-Za-z0-9\s\._,\-\(\)\/&\'+]+$/u'
        : '/^[A-Za-z0-9\s\._]+$/u';
    if (!preg_match($pattern, $value)) {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    return null;
}

function val_long_text(string $value, string $fieldLabel, int $max = 2000, bool $required = true): ?string
{
    $value = trim($value);
    if ($required && $value === '') {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    if (mb_strlen($value) > $max) {
        return __('err_char_limit');
    }
    return null;
}

function val_number($value, string $fieldLabel, float $min = 0, float $max = 99999999): ?string
{
    if ($value === '' || $value === null || !is_numeric($value)) {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    $num = (float)$value;
    if ($num < $min || $num > $max) {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    return null;
}

function val_age($age): ?string
{
    if ($age === '' || $age === null || !preg_match('/^\d+$/', (string)$age)) {
        return 'Enter a valid age.';
    }
    $n = (int)$age;
    if ($n < 15 || $n > 100) {
        return 'Enter a valid age.';
    }
    return null;
}

function val_experience($exp, int $age): ?string
{
    if ($exp === '' || $exp === null || !preg_match('/^\d+$/', (string)$exp)) {
        return 'Enter a valid experience.';
    }
    $n = (int)$exp;
    if ($n < 0) {
        return 'Enter a valid experience.';
    }
    if ($n >= $age) {
        return __('err_exp_lt_age');
    }
    return null;
}

function val_coords($lat, $lng): ?string
{
    if (!is_numeric($lat) || !is_numeric($lng)) {
        return 'Please pin your location on the map.';
    }
    $latF = (float)$lat;
    $lngF = (float)$lng;
    if ($latF < -90 || $latF > 90 || $lngF < -180 || $lngF > 180) {
        return 'Please pin a valid location on the map.';
    }
    return null;
}

function val_enum(string $value, array $allowed, string $fieldLabel): ?string
{
    if (!in_array($value, $allowed, true)) {
        return 'Enter a valid ' . strtolower($fieldLabel) . '.';
    }
    return null;
}

/** Reference lists matching PDF Section 9 */
function employer_employment_types(): array
{
    return ['Full time', 'Part time', 'Internship'];
}

function seeker_employment_types(): array
{
    return ['Full time', 'Half time', 'Casual'];
}

function job_types(): array
{
    return ['Full time', 'Part time', 'Casual', 'Contract', 'Temporary', 'Internship', 'Volunteer', 'Other'];
}

function workplace_types(): array
{
    return ['On-site', 'Hybrid', 'Remote'];
}
