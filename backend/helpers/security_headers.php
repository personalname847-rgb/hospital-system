<?php

declare(strict_types=1);

function sendSecurityHeaders(bool $authenticated = false): void
{
    header("X-Content-Type-Options: nosniff");
    header("X-Frame-Options: DENY");
    header("Referrer-Policy: no-referrer");
    header("Permissions-Policy: camera=(), microphone=(), geolocation=()");
    header("Content-Security-Policy: default-src 'self'; script-src 'self'; style-src 'self'; img-src 'self' data:; frame-ancestors 'none'");
    if ($authenticated) {
        header('Cache-Control: no-store, private');
    }
}
