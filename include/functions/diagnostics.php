<?php

// Report the location and category without recording request data or error text.
function myErrorHandler(int $errno, string $errstr, string $errfile, int $errline): bool
{
    if (error_reporting() & $errno) {
        error_log(sprintf('Quiltsco PHP error %d in %s:%d', $errno, basename($errfile), $errline));
    }

    if ($errno === E_USER_ERROR || $errno === E_USER_WARNING) {
        quiltscoStopRequest();
    }
    return true;
}

function quiltscoExceptionHandler(Throwable $error): void
{
    error_log(sprintf(
        'Quiltsco exception in %s:%d (code %d)',
        basename($error->getFile()),
        $error->getLine(),
        (int) $error->getCode()
    ));
    quiltscoStopRequest();
}

function quiltscoStopRequest(): never
{
    if (PHP_SAPI !== 'cli' && !headers_sent()) {
        http_response_code(500);
        header('Cache-Control: no-store, private');
        header('Content-Type: text/plain; charset=UTF-8');
        echo 'This request could not be completed. Please try again later.';
    }
    exit(1);
}
