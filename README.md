# Greg's Calc Pro

Vue-evaluated calculator with a Laravel storage API.

## Stack

- Laravel 12 (PHP 8.4)
- Vue 3 + Vite (JavaScript)
- SQLite (default)
- Vitest + Vue Test Utils for frontend tests
- PHPUnit for backend tests

## Features

- Supports arithmetic operators: `+`, `-`, `*`, `/`
- Supports complex expressions, including nested parentheses, `sqrt(...)`, and exponent `^`
- Evaluates expressions in the Vue app before persistence
- Verifies on Laravel that submitted `result` matches submitted `expression`
- Persists successful calculations to history
- Session-scoped ticker tape history (isolated per browser session)
- Delete individual history entries
- Clear all history for current session
- Inline client/API validation errors in the UI

## Quick Start

1. Install dependencies:

```bash
composer install
npm install
```

2. Configure environment:

```bash
cp .env.example .env
php artisan key:generate
```

3. Create SQLite database file and migrate:

```bash
touch database/database.sqlite
php artisan migrate
```

4. Run app locally:

```bash
composer run dev
```

This starts Laravel, queue worker, logs, and Vite concurrently.

## Test Commands

Run backend tests:

```bash
php artisan test
```

Run frontend component tests:

```bash
npm test
```

Build frontend assets:

```bash
npm run build
```

## API Endpoints

All API routes are under `/api` and intentionally use `web` middleware so session scoping is available.

### `GET /api/calculations`
Returns current session history (newest first).

Response:

```json
{
  "data": [
    {
      "id": 12,
      "expression": "sqrt((((9*9)/12)+(13-4))*2)^2",
      "result": "31.5",
      "created_at": "2026-02-17T17:10:00.000000Z",
      "updated_at": "2026-02-17T17:10:00.000000Z"
    }
  ]
}
```

### `POST /api/calculations`
Stores one precomputed expression/result pair.

The frontend is responsible for expression parsing/evaluation before calling this endpoint.
Laravel re-evaluates the expression and rejects requests where `result` does not match.

Request:

```json
{
  "expression": "2 + 2",
  "result": "4"
}
```

Success response: `201 Created`

```json
{
  "data": {
    "id": 13,
    "expression": "2 + 2",
    "result": "4",
    "created_at": "2026-02-17T17:11:00.000000Z",
    "updated_at": "2026-02-17T17:11:00.000000Z"
  }
}
```

Validation response: `422 Unprocessable Entity`

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "result": [
      "A calculation result is required."
    ]
  }
}
```

Example invalid numeric result response:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "result": [
      "The result must be a finite number."
    ]
  }
}
```

Example mismatched result response:

```json
{
  "message": "The given data was invalid.",
  "errors": {
    "result": [
      "The result does not match the expression."
    ]
  }
}
```

### `DELETE /api/calculations/{id}`
Deletes one calculation for current session only.

Response: `204 No Content`

### `DELETE /api/calculations`
Clears all calculations for current session only.

Response: `204 No Content`

## Notes

- Expressions are evaluated in Vue and verified for accuracy in Laravel before storage.
- History ordering is newest-first.
- Cross-session deletion attempts resolve to `404 Not Found` to prevent data leakage.
- Delete endpoints soft-delete calculations so historical records are retained in storage.
