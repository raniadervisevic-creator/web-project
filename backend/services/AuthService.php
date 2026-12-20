<?php
require_once __DIR__ . '/UserService.php';
require_once __DIR__ . '/../config/Logger.php';
require_once __DIR__ . '/../config/Roles.php';

use Firebase\JWT\JWT;

/**
 * Registration, login and "my profile".
 *
 * Login gives the user a TOKEN (a JWT): a signed piece of text that says who they are
 * and until when it is valid. The browser sends it with every request; AuthMiddleware checks it.
 */
class AuthService
{
    private UserService $users;
    private array $jwtConfig;

    public function __construct()
    {
        $this->users = new UserService();
        $this->jwtConfig = (require __DIR__ . '/../config/config.local.php')['jwt'];
    }

    /** Everybody who registers is a PARENT, whatever "role" the request contains */
    public function register(array $data): array
    {
        unset($data['role']);
        $data['role'] = Roles::PARENT;
        $user = $this->users->create($data); // checks the fields, hashes the password, 409 if email exists
        Logger::info("REGISTER user={$user['id']} role={$user['role']}");
        return ['token' => $this->createToken($user), 'user' => $user];
    }

    public function login(array $data): array
    {
        $email = trim($data['email'] ?? '');
        $password = $data['password'] ?? '';
        if ($email === '' || $password === '') {
            throw new Exception('Please enter your email and password.', 400);
        }

        $user = $this->users->getByEmailWithPassword($email);
        // password_verify() hashes the typed password the same way and compares it with the stored hash.
        // Unknown email and wrong password get the SAME message, so nobody can find out which emails exist.
        if (!$user || !password_verify($password, $user['password_hash'])) {
            Logger::error("LOGIN FAILED email=$email");
            throw new Exception('Wrong email or password.', 401);
        }

        $user = $this->users->hidePassword($user);
        Logger::info("LOGIN user={$user['id']} role={$user['role']}");
        return ['token' => $this->createToken($user), 'user' => $user];
    }

    /** The logged-in user's own profile (the id comes from the token) */
    public function me(array $tokenUser): array
    {
        return $this->users->getById((int) $tokenUser['id']);
    }

    /** A user may change only their name and phone here; email and role stay as they are */
    public function updateMe(array $tokenUser, array $data): array
    {
        $data = array_intersect_key($data, array_flip(['first_name', 'last_name', 'phone']));
        foreach (['first_name', 'last_name'] as $field) {
            if (isset($data[$field]) && trim($data[$field]) === '') {
                throw new Exception("The field '$field' is required.", 400);
            }
        }
        return $this->users->update((int) $tokenUser['id'], $data);
    }

    public function changePassword(array $tokenUser, array $data): void
    {
        $user = $this->users->getByEmailWithPassword($tokenUser['email']);
        if (!$user || !password_verify($data['current_password'] ?? '', $user['password_hash'])) {
            throw new Exception('Your current password is not correct.', 400);
        }
        $this->users->update((int) $user['id'], ['password' => $data['new_password'] ?? '']); // checks length, hashes
        Logger::info("PASSWORD CHANGED user={$user['id']}");
    }

    /**
     * Builds the token. Its middle part (the payload) can be READ by anybody,
     * so it holds only id, email, name and role — never the password.
     * The signature (made with our secret) proves that we made it and nobody changed it.
     */
    private function createToken(array $user): string
    {
        $payload = [
            'user' => [
                'id'         => (int) $user['id'],
                'email'      => $user['email'],
                'first_name' => $user['first_name'],
                'last_name'  => $user['last_name'],
                'role'       => $user['role'],
            ],
            'iss' => $this->jwtConfig['issuer'],
            'iat' => time(),                              // issued at
            'exp' => time() + $this->jwtConfig['ttl'],    // expires (24 hours later)
        ];
        return JWT::encode($payload, $this->jwtConfig['secret'], 'HS256');
    }
}
