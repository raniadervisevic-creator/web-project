# PROJECT DESCRIPTION

## This is a single page web application for the kindergarten Magični Svijet in Sarajevo. It includes a public landing page with the classes (programs), a contact form, parent registration and login, a parent dashboard where parents manage their children and enrollment applications, an events feed, and an admin panel. It's a university course project. Keep the project simple and straightforward.

# Stack:
-Frontend: plain html, css, javascript and bootstrap 5. spa hash routing (#/home, #/login...). AJAX (fetch) for all data.
-Backend: pure php with the flightphp framework, installed with composer (backend/composer.json). PDO with prepared statements for the database.
-Database: mysql
-Auth: JWT
-API docs: openapi / swagger (backend/swagger/openapi.yaml, page at /swagger/index.html)
-External API: openweathermap for the "today's sky" weather widget (home page and dashboard sidebar)

# Architecture rules:
-backend and frontend code never get mixed. backend only returns JSON, frontend is just html, css and js.
-the backend has 3 layers: routes, then services, then dao. routes only handle the http stuff. services have the business logic and validation and are the only ones allowed to call a dao. dao is the only layer that talks to the database.
-every DAO extends BaseDao and only passes its table name. extra queries for one table go in that table's DAO.
-middleware lives in backend/middleware and is reusable, never copy pasted into routes:
  -AuthMiddleware checks the JWT from the Authorization: Bearer header (401 if missing, wrong or expired) and saves the user with Flight::set('user'). the protected routes are registered inside one Flight::group in index.php that has AuthMiddleware.
  -RoleMiddleware gets the allowed roles in its constructor, like new RoleMiddleware([Roles::ADMIN, Roles::TEACHER]), and returns 403 otherwise. role names only come from backend/config/Roles.php, never typed as strings.
  -RequestLoggerMiddleware writes one line per request to info.log: [time] INFO METHOD /path status user=id role=role Nms
  -ErrorMiddleware is registered with Flight::map('error') and turns every error into JSON.
-the logged in user always comes from the token (Flight::get('user')), never from the request body. "a parent can only see/change their own children and enrollments" is checked in the service (BaseService::checkOwner), not in the route.
-new accounts from /auth/register are always parents. only an admin can create teachers and admins (POST /users).
-a failed login always says "Wrong email or password." no matter if the email or the password was wrong. never tell the user which one.
-services throw an Exception with the HTTP status as the code (400 bad input, 404 not found, 409 conflict, 503 weather down). the error handler in backend/index.php turns it into JSON {"message": "..."}. any other error returns 500 with a safe message and the details go to logs/error.log.
-every endpoint returns JSON with the right status code: 200 ok, 201 created, 400, 401, 403, 404, 409, 500.
-every new endpoint must have its auth decided: public, any logged-in user, or RoleMiddleware with the allowed roles. write it in the endpoint's description in openapi.yaml.
-every new endpoint must also be added to backend/swagger/openapi.yaml.
-views in the frontend have no AJAX calls inside them. only js/api.js talks to the backend, and the page scripts in js/pages use it.
-there is no mock or hardcoded data in the frontend. all data comes from the backend through js/api.js. the api address is API_BASE_URL in js/config.js.
-js/api.js sends the token with every request. on 401 it logs the user out and opens the login page, on 403 it shows a "no permission" message.
-role based UI uses css classes from js/auth.js: guest-only, auth-only, parent-only, staff-only, teacher-only, admin-only. hiding a button is only for looks; the backend must always check the role too.
-the weather api is only called from the backend (WeatherService), never from the frontend, so the api key stays secret. it needs a timeout, error logging and a friendly fallback message.
-everything from the api is escaped with Utils.esc() before it goes into html.
-never hardcode secrets. db password, jwt secret and api keys go in backend/config/config.local.php which is not committed. config.example.php has to stay up to date with it.
-passwords are stored only as hashes (password_hash) and password_hash is never sent back by the API.
-never show stack traces, sql queries or file paths in api responses.
-logging goes through backend/config/Logger.php (Logger::info and Logger::error). info log and error log go in backend/logs/info.log and backend/logs/error.log. never log passwords, tokens or the weather url (it has the api key in it).

# Folder structure:
-backend: routes, services, dao, middleware, config, logs, swagger and index.php (the entry point)
-backend/vendor is created by composer and is not committed. composer.json and composer.lock are committed.
-frontend: css, js (with js/pages), views (with views/layouts), assets and index.html
-database: the .sql file with schema and sample data
-docs: AI_LOG.md and the erd image

# Naming:
-php classes are PascalCase and end with their layer, like EnrollmentDao and EnrollmentService. file name is the same as the class name.
-each entity has one routes file named like ChildRoutes.php, and one service named like ChildService.php that extends BaseService.
-database tables are snake_case and plural, like enrollments. columns are snake_case too, like date_of_birth.
-api routes are lowercase and plural, like /children and /programs/{id}
-js and view files are lowercase with dashes, like auth-pages.js and not-found.html

# Roles:
admin, parent and teacher (constants in backend/config/Roles.php)
-guest (not logged in): programs, weather, contact form, newsletter, register, login
-parent: own children and own enrollments (apply, cancel while pending), events, own profile
-teacher: sees all children and enrollments, can add and edit events (not delete)
-admin: everything, including users, programs, approving enrollments and contact messages. an admin can't delete their own account.

# Running locally:
-install: cd backend, then composer install (flightphp and firebase/php-jwt)
-config.local.php needs the db login, the jwt secret (at least 32 characters) and the openweathermap key
-frontend: open frontend/index.html with live server
-start the api: C:\xampp\php\php.exe -S localhost:8080 -t backend backend/index.php
-mysql runs in xampp, database name magicni_svijet

# Git:
One branch per milestone (milestone1 to milestone5). never merge a milestone branch into main.

# How the AI should work with me:
-ask me before installing any new package, library or framework. bootstrap 5, flightphp and firebase/php-jwt are enough for now.
-only do the task I asked for. small focused changes are better than rewriting whole files.
-follow the layers and folders described above. if something doesn't fit, tell me instead of changing the structure on your own.
-new pages should look like the rest of the site: same pastel colors, Lobster Two and Nunito fonts, rounded cards, bubbles and clouds.
-use placeholders like [TEACHER NAME] instead of making up real names, prices or contact info.
-after writing code, give me a short plain explanation of what it does and why, because I need to understand and present every part of the project myself.
