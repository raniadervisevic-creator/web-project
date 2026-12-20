# Magični Svijet — Kindergarten Web Application

## Project Description
A full-stack, single-phase web application designed for managing kindergarten operations, programs, children enrollments, and parent communications.

## Milestone 1 Status
The application has three types of users. Guests can explore the kindergarten, its classes and contact information. Parents can manage their profile and children, apply for classes and track the status of their applications. Administrators manage all content and approve or reject applications.

Additionally for Milestone 1:
- **Repository Setup:** Standardized directory hierarchy initialized for backend and frontend separation.
- **Frontend:** Static Single-Page Application (SPA) structure constructed with HTML5, CSS, and Bootstrap views.
- **Database Planning:** Entity-Relationship Diagram (ERD) designed and saved to `docs/erd.png` for 5 core entities.


## Entities & Relationships (Database Schema)
The database schema consists of **5 interconnected core entities** based on the ERD:

1. **USERS (`UserID`)**
   - Stores user accounts, credentials, and permissions.
   - **Attributes:** `FirstName`, `LastName`, `Email`, `Phone`, `PasswordHash`, `Role` (`admin`, `parent`, `teacher`), `CreatedAt`.
   - **Relationships:** One-to-Many with `CHILDREN`.

2. **CHILDREN (`ChildID`)**
   - Manages children registered in the system.
   - **Attributes:** `ParentID` (FK), `FirstName`, `LastName`, `DateOfBirth`, `Notes`, `CreatedAt`.
   - **Relationships:** Belongs to a `USER` (Parent); One-to-Many with `ENROLLMENTS`.

3. **PROGRAMS (`ProgramID`)**
   - Defines educational programs and age-group classes offered by the kindergarten.
   - **Attributes:** `Name`, `MinAge`, `MaxAge`, `Description`, `Schedule`, `Price`, `Capacity`, `Teacher`, `Image`.
   - **Relationships:** One-to-Many with `ENROLLMENTS` and optional One-to-Many with `EVENTS`.

4. **ENROLLMENTS (`EnrollmentID`)**
   - Junction entity tracking program applications and child enrollments.
   - **Attributes:** `ChildID` (FK), `ProgramID` (FK), `Status` (`pending`, `approved`, `active`, `rejected`), `StartDate`, `Notes`, `CreatedAt`.
   - **Relationships:** Links a `CHILD` to a `PROGRAM`.

5. **EVENTS (`EventID`)**
   - Manages kindergarten activities, outings, and special events.
   - **Attributes:** `ProgramID` (FK, nullable), `Title`, `Description`, `EventDate`, `Location`.
   - **Relationships:** Optionally linked to a specific `PROGRAM`.


## Entity-Relationship Diagram (ERD)
The draft ERD diagram is stored in the project repository at `docs/erd.png`.

## External API Integration (Planned)
- **Feature:** OpenWeatherMap API integration.
- **Usage:** Displays real-time local weather conditions to show optimal outdoor play conditions for kindergarten activities.

## Database
The database has 5 tables: users, children, programs, enrollments and events.
- users 1 — N children (a parent can have many children)
- children 1 — N enrollments (a child can apply for many programs)
- programs 1 — N enrollments
- programs 1 — N events (program_id can be empty = event for all groups)

## Running the backend locally
1. Start Apache and MySQL in XAMPP.
2. In phpMyAdmin, import `database/magicni_svijet.sql`.
3. Copy `backend/config/config.example.php` to `backend/config/config.local.php` and enter your database login.
4. Test the DAO layer: `C:\xampp\php\php.exe backend/tests/dao_test.php`

## Test accounts
- Admin: admin@magicnisvijet.ba / Admin123!
- Parent: parent@magicnisvijet.ba / Parent123! (Ana — children Lana and Mirza)
- Parent: amar@magicnisvijet.ba / Parent123!
- Teacher: teacher@magicnisvijet.ba / Teacher123!

## Running the API (Milestone 3)
1. Install dependencies: `cd backend` → `composer install`
2. Make sure `backend/config/config.local.php` exists (copy of `config.example.php`) with your database login and OpenWeatherMap API key.
3. Start MySQL in XAMPP and import `database/magicni_svijet.sql`.
4. Start the API: `C:\xampp\php\php.exe -S localhost:8080 -t backend backend/index.php`
5. API documentation (Swagger): http://localhost:8080/swagger/index.html

## Backend layers
- **routes/** — FlightPHP endpoints, only handle HTTP and return JSON
- **services/** — business logic and validation, the only layer that calls DAOs
- **dao/** — database access with PDO prepared statements
- **WeatherService** — calls OpenWeatherMap (GET /weather) with a timeout, error logging and a friendly fallback message

## Milestone 4 — login, roles, middleware and the connected frontend

### Running the whole app
1. Start MySQL in XAMPP and import `database/magicni_svijet.sql` (it now also creates the `inquiries` table for the contact form).
2. `cd backend` → `composer install` (installs FlightPHP and `firebase/php-jwt`).
3. In `backend/config/config.local.php` set the `jwt` → `secret` to a long random text (at least 32 characters). This file is not committed; `config.example.php` shows the expected keys.
4. Start the API: `C:\xampp\php\php.exe -S localhost:8080 -t backend backend/index.php`
5. Open `frontend/index.html` with VS Code Live Server. The frontend calls the API at `API_BASE_URL` in `frontend/js/config.js` (`http://localhost:8080`). There is no mock data any more — everything comes from the database.

### How login works
- `POST /auth/register` creates a **parent** account (a role sent by the user is ignored). `POST /auth/login` checks the hashed password.
- If the email or password is wrong, the answer is always the same: **"Wrong email or password."** — so nobody can find out which emails are registered.
- On success the backend returns a **JWT** (valid 24 h). The frontend keeps it in `localStorage` and sends it on every request as `Authorization: Bearer <token>`.
- Missing / changed / expired token → **401** → the frontend logs the user out and opens the login page.
- Logged in but not allowed → **403** → the frontend shows a "no permission" message.

### Who can do what
| | Guest | Parent | Teacher | Admin |
|---|---|---|---|---|
| Programs (classes) | view | view | view | full CRUD |
| Events | — | view | view, add, edit | full CRUD |
| Children | — | own children: view, add, edit, delete | view all | full CRUD |
| Enrollments | — | own children: view, apply, cancel while pending | view all | full CRUD, approve / reject |
| Users | — | own profile only | own profile only | full CRUD (not own account delete) |
| Contact messages | send | send | send | read, delete |
| Weather | ✓ | ✓ | ✓ | ✓ |

The menus also change by role (for example only staff see "Manage", and a teacher only sees the Events tab there), but the real protection is in the backend.

### Middleware (`backend/middleware/`)
- **AuthMiddleware** — reads the token, checks it, and remembers the user for the request (401 if not OK).
- **RoleMiddleware** — reusable, gets the allowed roles, e.g. `new RoleMiddleware([Roles::ADMIN, Roles::TEACHER])` (403 if not allowed).
- **RequestLoggerMiddleware** — writes one line per request to `logs/info.log`, e.g. `[2026-12-19 15:23:21] INFO GET /children 200 user=2 role=parent 14ms`
- **ErrorMiddleware** — every error becomes JSON `{"message": "..."}`; unexpected errors give a safe 500 message and the details go to `logs/error.log`.
- Ownership ("a parent may only touch their own child") is checked in the services, using the user id from the token — never from the request body.

### Logs
- `backend/logs/info.log` — every request, logins, registrations, weather calls.
- `backend/logs/error.log` — failed logins, 4xx/5xx errors, weather API failures. Passwords and tokens are never logged.

