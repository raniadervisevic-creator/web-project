<?php
require_once __DIR__ . '/../services/UserService.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Users. Inside the protected group (login required), and every route here is ADMINS ONLY.
 * Other users see and change only their own account, through /auth/me (AuthRoutes.php).
 */
$usersService = new UserService();
$adminOnly = new RoleMiddleware([Roles::ADMIN]);

Flight::route('GET /users', function () use ($usersService) {
    Flight::json($usersService->getAll());
})->addMiddleware($adminOnly);

Flight::route('GET /users/@id:[0-9]+', function ($id) use ($usersService) {
    Flight::json($usersService->getById((int) $id));
})->addMiddleware($adminOnly);

Flight::route('POST /users', function () use ($usersService) {
    $data = Flight::request()->data->getData();
    Flight::json($usersService->create($data), 201);
})->addMiddleware($adminOnly);

Flight::route('PUT /users/@id:[0-9]+', function ($id) use ($usersService) {
    $data = Flight::request()->data->getData();
    Flight::json($usersService->update((int) $id, $data));
})->addMiddleware($adminOnly);

Flight::route('DELETE /users/@id:[0-9]+', function ($id) use ($usersService) {
    $usersService->delete((int) $id, Flight::get('user'));
    Flight::json(['message' => 'User deleted.']);
})->addMiddleware($adminOnly);
