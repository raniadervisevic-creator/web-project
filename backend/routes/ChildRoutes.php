<?php
require_once __DIR__ . '/../services/ChildService.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Children. All routes here are inside the protected group in index.php,
 * so AuthMiddleware has already checked the token (401 if missing).
 *
 * Who may do what:
 *   GET           → everybody logged in (a parent only gets their own children — decided in the service)
 *   POST/PUT/DELETE → admins and parents (a parent only their own — checked in the service)
 * Flight::get('user') is the logged-in user from the token.
 */
$childrenService = new ChildService();

Flight::route('GET /children', function () use ($childrenService) {
    Flight::json($childrenService->getAll(Flight::get('user')));
});

Flight::route('GET /children/@id:[0-9]+', function ($id) use ($childrenService) {
    Flight::json($childrenService->getById((int) $id, Flight::get('user')));
});

Flight::route('POST /children', function () use ($childrenService) {
    $data = Flight::request()->data->getData();
    Flight::json($childrenService->create($data, Flight::get('user')), 201);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::PARENT]));

Flight::route('PUT /children/@id:[0-9]+', function ($id) use ($childrenService) {
    $data = Flight::request()->data->getData();
    Flight::json($childrenService->update((int) $id, $data, Flight::get('user')));
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::PARENT]));

Flight::route('DELETE /children/@id:[0-9]+', function ($id) use ($childrenService) {
    $childrenService->delete((int) $id, Flight::get('user'));
    Flight::json(['message' => 'Child deleted.']);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::PARENT]));
