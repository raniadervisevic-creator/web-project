<?php
require_once __DIR__ . '/../services/EnrollmentService.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Enrollments (applications for a program). Inside the protected group (login required).
 *
 *   GET    → everybody logged in (a parent only sees their own children's applications)
 *   POST   → admins and parents (a parent only for their own child, always "pending")
 *   PUT    → admins only (e.g. approve or reject)
 *   DELETE → admins and parents (a parent only their own, and only while pending)
 */
$enrollmentsService = new EnrollmentService();

Flight::route('GET /enrollments', function () use ($enrollmentsService) {
    Flight::json($enrollmentsService->getAll(Flight::get('user')));
});

Flight::route('GET /enrollments/@id:[0-9]+', function ($id) use ($enrollmentsService) {
    Flight::json($enrollmentsService->getById((int) $id, Flight::get('user')));
});

Flight::route('POST /enrollments', function () use ($enrollmentsService) {
    $data = Flight::request()->data->getData();
    Flight::json($enrollmentsService->create($data, Flight::get('user')), 201);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::PARENT]));

Flight::route('PUT /enrollments/@id:[0-9]+', function ($id) use ($enrollmentsService) {
    $data = Flight::request()->data->getData();
    Flight::json($enrollmentsService->update((int) $id, $data));
})->addMiddleware(new RoleMiddleware([Roles::ADMIN]));

Flight::route('DELETE /enrollments/@id:[0-9]+', function ($id) use ($enrollmentsService) {
    $enrollmentsService->delete((int) $id, Flight::get('user'));
    Flight::json(['message' => 'Enrollment deleted.']);
})->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::PARENT]));
