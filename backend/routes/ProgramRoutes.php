<?php
require_once __DIR__ . '/../services/ProgramService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Programs (classes). This file is OUTSIDE the protected group, because visitors
 * who are not logged in must see the classes on the home page.
 *
 *   GET             → everybody, even without login
 *   POST/PUT/DELETE → admins only: first AuthMiddleware (401), then RoleMiddleware (403)
 */
$programsService = new ProgramService();

Flight::route('GET /programs', function () use ($programsService) {
    Flight::json($programsService->getAll());
});

Flight::route('GET /programs/@id:[0-9]+', function ($id) use ($programsService) {
    Flight::json($programsService->getById((int) $id));
});

Flight::route('POST /programs', function () use ($programsService) {
    $data = Flight::request()->data->getData();
    Flight::json($programsService->create($data), 201);
})->addMiddleware([new AuthMiddleware(), new RoleMiddleware([Roles::ADMIN])]);

Flight::route('PUT /programs/@id:[0-9]+', function ($id) use ($programsService) {
    $data = Flight::request()->data->getData();
    Flight::json($programsService->update((int) $id, $data));
})->addMiddleware([new AuthMiddleware(), new RoleMiddleware([Roles::ADMIN])]);

Flight::route('DELETE /programs/@id:[0-9]+', function ($id) use ($programsService) {
    $programsService->delete((int) $id);
    Flight::json(['message' => 'Program deleted.']);
})->addMiddleware([new AuthMiddleware(), new RoleMiddleware([Roles::ADMIN])]);
