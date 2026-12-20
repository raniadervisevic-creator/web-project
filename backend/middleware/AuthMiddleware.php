<?php
use Firebase\JWT\JWT;
use Firebase\JWT\Key;
use Firebase\JWT\ExpiredException;

/**
 * AUTHENTICATION: "Who are you?"
 *
 * Runs BEFORE every protected route. It reads the token from the header
 *     Authorization: Bearer <token>
 * and checks it. No token, a changed token or an expired token → 401,
 * and the route never runs.
 *
 * If the token is fine, the user inside it is saved with Flight::set('user', ...),
 * so routes and services can use Flight::get('user') — e.g. Flight::get('user')['id'].
 */
class AuthMiddleware
{
    public function before($params)
    {
        $token = $this->readToken();
        if (!$token) {
            throw new Exception('Missing authentication token.', 401);
        }

        $config = (require __DIR__ . '/../config/config.local.php')['jwt'];
        try {
            // decode() checks the signature (nobody changed the token) and the expiry time
            $decoded = JWT::decode($token, new Key($config['secret'], 'HS256'));
        } catch (ExpiredException $e) {
            throw new Exception('Your session has expired. Please log in again.', 401);
        } catch (Throwable $e) {
            throw new Exception('Invalid authentication token.', 401);
        }

        Flight::set('user', (array) $decoded->user);
    }

    /** Takes the token out of "Authorization: Bearer <token>" */
    private function readToken(): ?string
    {
        $header = Flight::request()->getHeader('Authorization');
        if ($header === '' && isset($_SERVER['REDIRECT_HTTP_AUTHORIZATION'])) {
            $header = $_SERVER['REDIRECT_HTTP_AUTHORIZATION']; // some Apache setups rename it
        }
        if (!str_starts_with($header, 'Bearer ')) {
            return null;
        }
        return trim(substr($header, 7));
    }
}
