# Dental Clinic RESTful API

A Laravel API-only training project for managing dental specialties, doctors, weekly schedules, appointments, medical records, JWT authentication, and dynamic roles/permissions.

## Requirements

- PHP 8.3+
- Composer 2
- MySQL 8+ or a compatible MariaDB version
- Postman (for API testing)

The project uses Laravel 13, `tymon/jwt-auth`, and `spatie/laravel-permission`.

## Installation

1. Extract the project and open its folder in the terminal.
2. Install PHP dependencies:

   ```bash
   composer install
   ```

3. Create a MySQL database named `dental_clinic` in phpMyAdmin. No tables need to be created manually.
4. Copy the environment file:

   ```bash
   copy .env.example .env
   ```

   On macOS/Linux use `cp .env.example .env`.

5. Update the database settings in `.env`.
6. Generate the Laravel application key:

   ```bash
   php artisan key:generate
   ```

7. Publish the JWT configuration:

   ```bash
   php artisan vendor:publish --provider="Tymon\\JWTAuth\\Providers\\LaravelServiceProvider"
   ```

8. Generate the JWT secret:

   ```bash
   php artisan jwt:secret
   ```

9. Run migrations and seed demo data:

   ```bash
   php artisan migrate --seed
   ```

10. Start the server:

   ```bash
   php artisan serve
   ```

The API base URL is `http://127.0.0.1:8000/api`.

## Demo accounts

All demo accounts use `Password123!`.

| Role | Email |
|---|---|
| General manager | manager@clinic.test |
| Receptionist | reception@clinic.test |
| Doctor 1 | doctor1@clinic.test |
| Doctor 2 | doctor2@clinic.test |
| Patient 1 | patient1@clinic.test |
| Patient 2 | patient2@clinic.test |
| Restricted patient | patient3@clinic.test |

These are local development credentials only. Never use them in production.

## Main API groups

- `POST /auth/register`, `POST /auth/login`
- `GET /auth/me`, `POST /auth/logout`, `POST /auth/refresh`
- `GET /specialties`, `GET /doctors?specialty_id=1`
- `GET /doctors/{doctor}/available-times?date=YYYY-MM-DD`
- `POST /appointments`, `GET /appointments` (staff), `GET /appointments/{appointment}`, `GET /my-appointments`
- `POST /appointments/{appointment}/cancel`
- `GET /doctor/schedule?date=YYYY-MM-DD`
- `POST /appointments/{appointment}/check-in`
- `POST /appointments/{appointment}/no-show`
- `GET/PUT /appointments/{appointment}/medical-record`
- Role and permission management endpoints under `/admin`.
- `POST /patients` for receptionist/manager patient registration.
- `POST /patients/{user}/unrestrict` for manager restriction release.

See `postman/` for request examples and the expected response envelope.

## Authentication

Login with `POST /api/auth/login`. Copy `access_token` from the response and set the Postman Authorization type to Bearer Token for protected endpoints.

## Response format

All API responses follow this structure:

```json
{
  "success": true,
  "message": "Request completed.",
  "data": {},
  "errors": null
}
```

## Important notes

- The database is intentionally not included. Create the empty database first; migrations create all tables.
- `vendor/` and `.env` are intentionally excluded from version control.
- The detailed requirements analysis is in `ANALYSIS.md`.
- Design decisions and implementation findings are in `DESIGN.md`.
- Follow `GIT_WORKFLOW.md` for the staged commit history required by the assignment.
- This package is a source project template. Run Composer installation and the test checklist in `RUN.md` on the target machine before treating it as verified.
