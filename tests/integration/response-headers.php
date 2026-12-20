<?php

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus\api;

/** Observe the native append-only header calls that PHP CLI otherwise discards. */
function header(string $line, bool $replace = true, int $code = 0): void
{
    if (str_starts_with($line, 'Set-Cookie:')) {
        $GLOBALS['sirus_test_cookie_headers'][] = [ $line, $replace ];
    }
    \header($line, $replace, $code);
}
