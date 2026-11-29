<?php

declare(strict_types=1);

function isValidAccountPassword(string $password): bool
{
    $length = strlen($password);

    return $length >= 12
        && $length <= 4096
        && preg_match('/[A-Z]/', $password) === 1
        && preg_match('/[a-z]/', $password) === 1
        && preg_match('/[0-9]/', $password) === 1
        && preg_match('/[^A-Za-z0-9\s]/', $password) === 1;
}
