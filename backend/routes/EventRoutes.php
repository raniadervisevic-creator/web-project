<?php
require_once __DIR__ . '/../services/EventService.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Events. Inside the protected group (login required).
 *
 *   GET      → everybody logged in
 *   POST/PUT → admins and teachers
 *   DELETE   → admins only
 */
$eventsService = new EventService();

Flight::route('GET /events', function () use ($eventsService) {
    Flight::json($eventsService->getAll());
});

Flight::route('GET /events/upcoming', function () use ($eventsService) {
    Flight::json($eventsService->getUpcoming());
});

Flight::route('GET /events/@id:[0-9]+', function ($id) use ($eventsService) {
    Flight::json($eventsService->getById((int) $id));
});

Flight::route('POST /events', function () use ($eventsService) {
    $data = Flight::request()->data->getData();
    Flight::json($eventsService->create($data), 201);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::TEACHER]));

Flight::route('PUT /events/@id:[0-9]+', function ($id) use ($eventsService) {
    $data = Flight::request()->data->getData();
    Flight::json($eventsService->update((int) $id, $data));
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::TEACHER]));

Flight::route('DELETE /events/@id:[0-9]+', function ($id) use ($eventsService) {
    $eventsService->delete((int) $id);
    Flight::json(['message' => 'Event deleted.']);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));
