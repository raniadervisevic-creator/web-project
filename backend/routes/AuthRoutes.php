<?php
require_once __DIR__ . '/../services/AuthService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';

/**
 * Register, login and "my profile". OUTSIDE the protected group:
 * you can't need a token to get your first token.
 * The /auth/me routes add AuthMiddleware themselves, because they need to know who you are.
 */
$authService = new AuthService();

Flight::route('POST /auth/register', function () use ($authService) {
    $data = Flight::request()->data->getData();
    Flight::json($authService->register($data), 201);
});

Flight::route('POST /auth/login', function () use ($authService) {
    $data = Flight::request()->data->getData();
    Flight::json($authService->login($data));
});

Flight::route('GET /auth/me', function () use ($authService) {
    Flight::json($authService->me(Flight::get('user')));
})->addMiddleware(new AuthMiddleware());

Flight::route('PUT /auth/me', function () use ($authService) {
    $data = Flight::request()->data->getData();
    Flight::json($authService->updateMe(Flight::get('user'), $data));
})->addMiddleware(new AuthMiddleware());

Flight::route('PUT /auth/password', function () use ($authService) {
    $data = Flight::request()->data->getData();
    $authService->changePassword(Flight::get('user'), $data);
    Flight::json(['message' => 'Password updated.']);
})->addMiddleware(new AuthMiddleware());
