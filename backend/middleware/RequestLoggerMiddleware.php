<?php
require_once __DIR__ . '/../config/Logger.php';

/**
 * REQUEST LOGGING: one line in logs/info.log for EVERY request, e.g.
 *     [2026-12-19 10:15:04] INFO GET /children 200 user=2 role=parent 14ms
 *
 * before() runs at the start of every request (registered with Flight::before('start')).
 * It notes the start time and asks PHP to call writeLine() when the request is finished,
 * because only then do we know the status code and how long it took.
 * Passwords and tokens are never written to the log.
 */
class RequestLoggerMiddleware
{
    private float $startTime;

    public function before(): void
    {
        $this->startTime = microtime(true);
        register_shutdown_function([$this, 'writeLine']);
    }

    public function writeLine(): void
    {
        $method = $_SERVER['REQUEST_METHOD'] ?? '-';
        $path = parse_url($_SERVER['REQUEST_URI'] ?? '/', PHP_URL_PATH);
        $status = http_response_code();
        $user = Flight::get('user');
        $ms = round((microtime(true) - $this->startTime) * 1000);

        Logger::info(sprintf(
            '%s %s %d user=%s role=%s %dms',
            $method, $path, $status, $user['id'] ?? '-', $user['role'] ?? '-', $ms
        ));
    }
}
