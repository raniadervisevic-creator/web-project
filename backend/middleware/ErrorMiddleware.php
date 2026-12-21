<?php
require_once __DIR__ . '/../config/Logger.php';

/**
 * ERROR HANDLING: every error, anywhere in the backend, ends up here.
 * Registered once in index.php with Flight::map('error', [$errorMiddleware, 'handle']).
 *
 *  - Errors we throw on purpose carry their HTTP status as the exception code
 *    (400, 401, 403, 404, 409, 503). The user sees our message with that status.
 *  - Anything else (a bug, the database is down) becomes 500. The user only sees a
 *    short safe message; the details (class, message, file, line) go to logs/error.log.
 *
 * Every error is written to logs/error.log, e.g.
 *     [2026-12-19 10:17:02] ERROR GET /children 401 user=- role=- Missing authentication token.
 */
class ErrorMiddleware
{
    public function handle(Throwable $e): void
    {
        $code = $e->getCode();
        $isOurError = is_int($code) && $code >= 400 && $code < 600 && !($e instanceof PDOException);

        $status = $isOurError ? $code : 500;
        $details = $isOurError
            ? $e->getMessage()
            : get_class($e) . ': ' . $e->getMessage() . ' (' . basename($e->getFile()) . ':' . $e->getLine() . ')';

        $user = Flight::get('user');
        Logger::error(sprintf(
            '%s %s %d user=%s role=%s %s',
            $_SERVER['REQUEST_METHOD'] ?? '-',
            parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH),
            $status, $user['id'] ?? '-', $user['role'] ?? '-', $details
        ));

        $message = $isOurError ? $e->getMessage() : 'Something went wrong on our side. Please try again later.';
        Flight::jsonHalt(['message' => $message], $status);
    }
}
