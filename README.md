# Simple File Manager

A secure file management system — Laravel 12 API + Vue 3 frontend.

## Features

- User registration, login, logout (token-based via Laravel Sanctum)
- Upload up to 5 files per request (PDF, DOCX, PNG, JPG, ODT)
- Paginated file listing with search by name
- Download and delete files (with confirmation)

## Architecture

| Layer    | Tech                          |
|----------|-------------------------------|
| API      | PHP 8.2, Laravel 12, Sanctum  |
| Database | SQLite                        |
| Frontend | Vue 3, TypeScript, Vite       |
| Auth     | Bearer token (Sanctum)        |

The frontend uses a Vite dev-server proxy (`/api → http://localhost:8000`) so no CORS config is needed during local development. The API also has CORS configured for additional flexibility.

## Running with Docker

```bash
docker compose up -d --build
```

- Frontend: http://localhost:5173
- API:      http://localhost:8000

## Running locally (without Docker)

### API

```bash
cd api
composer install
composer require laravel/sanctum
cp .env.example .env
php artisan key:generate
php artisan migrate
php artisan serve
```

### Web

```bash
cd web
npm install
npm run dev
```

## API Endpoints

| Method | Path                      | Auth | Description              |
|--------|---------------------------|------|--------------------------|
| POST   | /api/auth/register        | No   | Register a new user      |
| POST   | /api/auth/login           | No   | Login, returns token     |
| POST   | /api/auth/logout          | Yes  | Revoke current token     |
| GET    | /api/files                | Yes  | List files (paginated)   |
| POST   | /api/files                | Yes  | Upload files (max 5)     |
| GET    | /api/files/{id}/download  | Yes  | Download a file          |
| DELETE | /api/files/{id}           | Yes  | Delete a file            |
