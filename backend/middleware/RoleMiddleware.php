<?php
require_once __DIR__ . '/../config/Roles.php';

/**
 * AUTHORIZATION: "Are you allowed to do this?"
 *
 * Used on a route in one line, with the list of roles that may call it:
 *     ->addMiddleware(new RoleMiddleware([Roles::ADMIN]))
 *     ->addMiddleware(new RoleMiddleware([Roles::ADMIN, Roles::TEACHER]))
 *
 * It runs AFTER AuthMiddleware, so we already know who the user is.
 * If their role is not in the list → 403, and the route never runs.
 */
class RoleMiddleware
{
    private array $allowedRoles;

    public function __construct(array $allowedRoles)
    {
        $this->allowedRoles = $allowedRoles;
    }

    public function before($params)
    {
        $user = Flight::get('user');
        // strict check (true): a missing role is never in the list, so the default answer is "no"
        if (!in_array($user['role'] ?? null, $this->allowedRoles, true)) {
            throw new Exception('You do not have permission to do this.', 403);
        }
    }
}
