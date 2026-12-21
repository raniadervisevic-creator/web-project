<?php
require_once __DIR__ . '/../services/InquiryService.php';
require_once __DIR__ . '/../middleware/AuthMiddleware.php';
require_once __DIR__ . '/../middleware/RoleMiddleware.php';

/**
 * Contact form and newsletter. OUTSIDE the protected group: visitors can send a message.
 * Reading and deleting the messages is for admins only.
 */
$inquiriesService = new InquiryService();

Flight::route('POST /inquiries', function () use ($inquiriesService) {
    $data = Flight::request()->data->getData();
    Flight::json($inquiriesService->create($data), 201);
});

Flight::route('POST /newsletter', function () use ($inquiriesService) {
    $data = Flight::request()->data->getData();
    Flight::json($inquiriesService->subscribe($data), 201);
});

Flight::route('GET /inquiries', function () use ($inquiriesService) {
    Flight::json($inquiriesService->getAll());
})->addMiddleware([new AuthMiddleware(), new RoleMiddleware([Roles::ADMIN])]);

Flight::route('DELETE /inquiries/@id:[0-9]+', function ($id) use ($inquiriesService) {
    $inquiriesService->delete((int) $id);
    Flight::json(['message' => 'Message deleted.']);
})->addMiddleware([new AuthMiddleware(), new RoleMiddleware([Roles::ADMIN])]);
