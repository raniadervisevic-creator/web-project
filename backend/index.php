<?php
/**
 * Entry point of the REST API. Every request comes here.
 * Run locally:  C:\xampp\php\php.exe -S localhost:8080 -t backend backend/index.php
 */

// With PHP's built-in server, let real files (like the Swagger page) be served directly
if (php_sapi_name() === 'cli-server' && is_file(__DIR__ . parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH))) {
    return false;
}

require_once __DIR__ . '/vendor/autoload.php';
require_once __DIR__ . '/config/Logger.php';
require_once __DIR__ . '/config/Roles.php';
require_once __DIR__ . '/middleware/AuthMiddleware.php';
require_once __DIR__ . '/middleware/RoleMiddleware.php';
require_once __DIR__ . '/middleware/RequestLoggerMiddleware.php';
require_once __DIR__ . '/middleware/ErrorMiddleware.php';

$config = require __DIR__ . '/config/config.local.php';

// CORS: allow the frontend (running on another port) to call the API
header('Access-Control-Allow-Origin: ' . $config['app']['cors_origin']);
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(204);
    exit;
}

// 1. REQUEST LOGGING: runs once at the start of EVERY request (one line in logs/info.log)
$requestLogger = new RequestLoggerMiddleware();
Flight::before('start', function () use ($requestLogger) {
    $requestLogger->before();
});

// 2. ERROR HANDLING: every exception becomes JSON with the right status (and a line in logs/error.log)
$errorMiddleware = new ErrorMiddleware();
Flight::map('error', [$errorMiddleware, 'handle']);

Flight::map('notFound', function () {
    Flight::json(['message' => 'This endpoint does not exist.'], 404);
});

Flight::route('GET /', function () {
    Flight::json(['message' => 'Magični Svijet API is running. Documentation: /swagger/index.html']);
});

// 3. PUBLIC ROUTES: no token needed (protected routes inside these files add the middleware themselves)
require_once __DIR__ . '/routes/AuthRoutes.php';      // register, login (+ /auth/me with login)
require_once __DIR__ . '/routes/ProgramRoutes.php';   // everybody may SEE the classes
require_once __DIR__ . '/routes/WeatherRoutes.php';   // the weather widget on the home page
require_once __DIR__ . '/routes/InquiryRoutes.php';   // contact form and newsletter

// 4. PROTECTED ROUTES: AuthMiddleware runs before EVERY route in this group (no valid token → 401).
//    A new route added to one of these files is protected automatically.
Flight::group('', function () {
    require_once __DIR__ . '/routes/UserRoutes.php';
    require_once __DIR__ . '/routes/ChildRoutes.php';
    require_once __DIR__ . '/routes/EnrollmentRoutes.php';
    require_once __DIR__ . '/routes/EventRoutes.php';
}, [new AuthMiddleware()]);

Flight::start();
