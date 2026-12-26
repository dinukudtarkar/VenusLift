# Political Application API

Laravel 13 API scaffold for user and role management. API endpoints use the `/api/v1` prefix and return a shared JSON envelope through `api_success()` / `api_error()`.

## Local setup

1. Start your local MySQL server (for example, MySQL in XAMPP).
2. Create the database from the project directory:

   ```powershell
   Get-Content database/create_database.sql | C:\xampp\mysql\bin\mysql.exe --host=127.0.0.1 --user=root
   ```

3. Set the MySQL connection values in `.env`. Defaults target `127.0.0.1:3306`, database `venuslift`, user `root`, and an empty password.
4. Install dependencies and prepare the database:

   ```powershell
   composer install
   php artisan key:generate
   php artisan migrate --seed
   php artisan l5-swagger:generate
   php artisan serve --host=127.0.0.1 --port=8000
   ```

Swagger UI is available at `http://127.0.0.1:8000/api/documentation`.

## API routes

| Method | Path | Purpose |
| --- | --- | --- |
| GET | `/api/v1/users` | Paginated user list (`page`, `per_page`, max 100) |
| POST | `/api/v1/auth/register` | Register a Citizen account and receive a token |
| POST | `/api/v1/auth/login` | Log in and receive a bearer token |
| POST | `/api/v1/auth/logout` | Revoke current token and record logout time |
| GET | `/api/v1/auth/me` | Read the authenticated user |
| GET | `/api/v1/auth/sessions` | Read your login/logout history |
| GET | `/api/v1/users` | List users (admin token required) |
| POST | `/api/v1/users` | Create a user (admin token required) |
| GET | `/api/v1/users/{user}` | Read a user (admin token required) |
| PUT/PATCH | `/api/v1/users/{user}` | Update a user (admin token required) |
| DELETE | `/api/v1/users/{user}` | Delete a user (admin token required) |
| GET | `/api/v1/users/{user}/login-history` | Read a user’s login/logout history (admin token required) |
| GET | `/api/v1/roles` | List seeded roles |
| GET | `/api/v1/roles/{role}` | Read a role |

User creation requires `name`, `email`, and `password` (minimum 8 characters). `role_id` is optional and must reference a role. Passwords are hashed by the Eloquent model and never included in API resources.

The default seeder creates the `admin`, `staff`, and `citizen` roles. Registration always creates a Citizen; it cannot assign elevated roles. User administration requires an administrator token. Login and registration are throttled to six requests per minute.

To create the first administrator, set `ADMIN_NAME`, `ADMIN_EMAIL`, and `ADMIN_PASSWORD` in `.env`, then run `php artisan db:seed --class=AdminSeeder`. If those values are missing, running the seeder interactively prompts for them. User rows store the latest login and logout timestamps, while `user_login_sessions` keeps a per-token history with device name, IP, and user agent. Bearer tokens expire after seven days by default (`SANCTUM_EXPIRATION`). Send the login token on protected calls as `Authorization: Bearer <access_token>`.

## Structure

- `app/Http/Controllers/Api/V1` — versioned endpoint controllers
- `app/Http/Requests/Api/V1` — request validation
- `app/DTOs` — validated input DTO
- `app/Services` — user write and query operations
- `app/Http/Resources/Api/V1` — response serialization
- `app/Support` — shared response class and global API helper functions
- `database/migrations` and `database/seeders` — schema and initial roles
- `app/OpenApi` — OpenAPI metadata; endpoint attributes live on controllers

These initial routes do not include authentication yet; protect user write routes before exposing this API outside local development.
