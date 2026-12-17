<?php
declare(strict_types=1);

function strLenUtf8(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value, 'UTF-8') : strlen($value);
}

function validateRegistration(array $input): array
{
    $fullName = trim((string) ($input['full_name'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');
    $passwordConfirmation = (string) ($input['password_confirmation'] ?? '');

    $errors = [];

    if ($fullName === '') {
        $errors['full_name'] = 'Nama lengkap wajib diisi.';
    } elseif (strLenUtf8($fullName) > 255) {
        $errors['full_name'] = 'Nama lengkap maksimal 255 karakter.';
    }

    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (strLenUtf8($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Format email tidak valid.';
    }

    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    } elseif (strlen($password) < 8) {
        $errors['password'] = 'Password minimal 8 karakter.';
    } elseif (strlen($password) > 255) {
        $errors['password'] = 'Password maksimal 255 karakter.';
    }

    if ($passwordConfirmation === '') {
        $errors['password_confirmation'] = 'Konfirmasi password wajib diisi.';
    } elseif ($password !== $passwordConfirmation) {
        $errors['password_confirmation'] = 'Konfirmasi password tidak cocok.';
    }

    return [
        'valid' => $errors === [],
        'data' => [
            'full_name' => $fullName,
            'email' => $email,
            'password' => $password,
        ],
        'errors' => $errors,
    ];
}

function validateLogin(array $input): array
{
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $password = (string) ($input['password'] ?? '');

    $errors = [];

    if ($email === '') {
        $errors['email'] = 'Email wajib diisi.';
    } elseif (filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Format email tidak valid.';
    }

    if ($password === '') {
        $errors['password'] = 'Password wajib diisi.';
    }

    return [
        'valid' => $errors === [],
        'data' => [
            'email' => $email,
            'password' => $password,
        ],
        'errors' => $errors,
    ];
}

function validateContact(array $input): array
{
    $name = trim((string) ($input['name'] ?? ''));
    $phone = trim((string) ($input['phone'] ?? ''));
    $email = strtolower(trim((string) ($input['email'] ?? '')));
    $addressRaw = trim((string) ($input['address'] ?? ''));
    $notesRaw = trim((string) ($input['notes'] ?? ''));

    $errors = [];

    if ($name === '') {
        $errors['name'] = 'Nama kontak wajib diisi.';
    } elseif (strLenUtf8($name) > 255) {
        $errors['name'] = 'Nama kontak maksimal 255 karakter.';
    }

    if ($phone === '') {
        $errors['phone'] = 'Nomor telepon wajib diisi.';
    } elseif (!preg_match('/^\+62[0-9]+$/', $phone) || strlen($phone) < 8 || strlen($phone) > 255) {
        $errors['phone'] = 'Nomor telepon harus diawali +62 dan hanya berisi angka (contoh: +6281234567890).';
    }

    if ($email === '') {
        $errors['email'] = 'Email kontak wajib diisi.';
    } elseif (strLenUtf8($email) > 255 || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $errors['email'] = 'Format email kontak tidak valid.';
    }

    $address = $addressRaw === '' ? null : $addressRaw;
    if ($address !== null && strLenUtf8($address) > 255) {
        $errors['address'] = 'Alamat maksimal 255 karakter.';
    }

    $notes = $notesRaw === '' ? null : $notesRaw;
    if ($notes !== null && strLenUtf8($notes) > 255) {
        $errors['notes'] = 'Catatan maksimal 255 karakter.';
    }

    return [
        'valid' => $errors === [],
        'data' => [
            'name' => $name,
            'address' => $address,
            'phone' => $phone,
            'email' => $email,
            'notes' => $notes,
        ],
        'errors' => $errors,
    ];
}

function validatePagination(mixed $pageInput, mixed $pageSizeInput, int $defaultSize = 20, int $maxSize = 100): array
{
    $page = filter_var($pageInput, FILTER_VALIDATE_INT);
    if ($page === false || $page < 1) {
        $page = 1;
    }

    $pageSize = filter_var($pageSizeInput, FILTER_VALIDATE_INT);
    if ($pageSize === false || $pageSize < 1) {
        $pageSize = $defaultSize;
    } elseif ($pageSize > $maxSize) {
        $pageSize = $maxSize;
    }

    return [
        'page' => $page,
        'page_size' => $pageSize,
    ];
}
