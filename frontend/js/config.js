/**
 * Frontend configuration.
 *
 * API_BASE_URL is where the backend runs. Start it with:
 *   C:\xampp\php\php.exe -S localhost:8080 -t backend backend/index.php
 *
 * No secrets belong in this file: it is downloaded by every visitor.
 * The OpenWeatherMap key and the JWT secret live ONLY in backend/config/config.local.php.
 */
const CONFIG = Object.freeze({
  API_BASE_URL: 'http://localhost:8080',

  REQUEST_TIMEOUT_MS: 10000,      // give up on slow requests after 10 s
  TOKEN_KEY: 'ms_token',          // localStorage key for the login token (JWT)
  USER_KEY: 'ms_user',            // localStorage key for the logged-in user's name etc.
  TOKEN_CHECK_INTERVAL_MS: 30000, // how often we check if the token expired

  DEFAULT_ROUTE: 'home',
  CITY: 'Sarajevo'
});
