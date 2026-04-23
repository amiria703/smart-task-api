# Smart Task API

A basic backend project demonstrating clean architecture, performance optimization, and engineering practices using Laravel technologies.

---

## Tech Stack

* PHP 8.3+
* Laravel 10+
* Laravel Octane
* Laravel Sanctum
* Redis 7+
* MySQL 8.0+ / PostgreSQL 15+
* Laravel Telescope
* Dockerized

---

## Description

### Core

* Authentication (Sanctum)
* Task CRUD
* Filtering, search, pagination

### Leveling-up

* Aggregation endpoint: `/api/tasks/insights`
* Redis caching with invalidation
* Queue-based async computation
* API Resources and form requests

---

### Insights Endpoint

GET /api/tasks/insights

Returns:

* Total tasks in details
* Completion rate
* Tasks per day (time-series)
* Top users

### Performance

* Cached via Redis
* Cache invalidated on write operations
* Optional precompute via queue job

---

### Laravel Telescope

Laravel Telescope  monitors:

* Database queries
* Cache hit/miss behavior
* Request lifecycle & latency
* Queue job execution

---

## Running it

`git clone https://github.com/amiria703/smart-task-api.git`
`cd smart-task-api`

`cp .env.example .env`

### Then, using docker:

`docker compose up -d`

Next, head to:
**http://localhost:8000**

Telescope: **http://localhost:8000/telescope**

Redis Commander:
`docker compose --profile tools up -d` -> **http://localhost:8081**

### Or:
```bash
# Edit .env — set DB_* and REDIS_* credentials, then:
php artisan key:generate
php artisan migrate --seed

php artisan queue:work redis --queue=insights,cache,default

php artisan serve
```

### Demo credentials (after seeding):
- Email: `demo@smarttask.app`
- Password: `password`

### API Ref
All protected endpoints require the `Authorization: Bearer {token}` header.

| Method | Endpoint | Description |
|--------|----------|-------------|
| `POST` | `/api/auth/register` | Register — returns user + token |
| `POST` | `/api/auth/login` | Login — returns user + token |
| `POST` | `/api/auth/logout` | Revoke current token |

### Tasks

| Method | Endpoint | Description |
|--------|----------|-------------|
| `GET` | `/api/tasks` | List tasks (filter + paginate) |
| `POST` | `/api/tasks` | Create task |
| `GET` | `/api/tasks/{id}` | Get single task |
| `PUT` | `/api/tasks/{id}` | Update task |
| `DELETE` | `/api/tasks/{id}` | Soft-delete task |
| `GET` | `/api/tasks/insights` | Aggregated stats (cached) |

### Filter Parameters (`GET /api/tasks`)

| Param | Type | Example |
|-------|------|---------|
| `status` | string | `pending`, `in_progress`, `completed`, `cancelled` |
| `priority` | string | `low`, `medium`, `high` |
| `category` | string | `backend` |
| `search` | string | `oauth` |
| `due_before` | date | `2025-06-01` |
| `due_after` | date | `2025-05-01` |
| `sort_by` | string | `due_date`, `created_at`, `title` |
| `sort_dir` | string | `asc`, `desc` |
| `per_page` | int | `15` (max 100) |


## Architecture
```
Request
  └─► ForceJsonResponse middleware      (ensures JSON errors)
  └─► Sanctum auth middleware
  └─► TaskFilterRequest / StoreTaskRequest  (validation layer)
  └─► Controller  (thin — delegates immediately)
        └─► TaskInsightsService         (aggregation + cache logic)
              └─► Redis Cache           (5-min TTL)
              └─► MySQL                 (on cache miss)

Write path:
  └─► Controller fires TaskStatusChanged event
        └─► InvalidateTaskInsightsCache listener (queued → Redis)
        └─► ComputeTaskInsights job (optional eager re-warm)
```

## Example API Responses

### GET /api/tasks

```json
{
  "data": [
    {
      "id": 42,
      "title": "Implement OAuth integration",
      "description": "Add Google and GitHub OAuth via Socialite",
      "status": "in_progress",
      "priority": "high",
      "category": "backend",
      "tags": ["auth", "socialite"],
      "due_date": "2025-06-01T00:00:00+00:00",
      "completed_at": null,
      "is_overdue": false,
      "created_at": "2025-05-01T10:23:00+00:00",
      "updated_at": "2025-05-10T08:00:00+00:00"
    }
  ],
  "meta": {
    "total": 87,
    "per_page": 15,
    "current_page": 1,
    "last_page": 6,
    "from": 1,
    "to": 15
  },
  "links": {
    "first": "https://api.example.com/api/tasks?page=1",
    "last": "https://api.example.com/api/tasks?page=6",
    "prev": null,
    "next": "https://api.example.com/api/tasks?page=2"
  }
}
```

### GET /api/tasks/insights

```json
{
  "data": {
    "summary": {
      "total": 87,
      "completed": 54,
      "pending": 18,
      "in_progress": 11,
      "cancelled": 4,
      "overdue": 6,
      "high_priority_open": 9,
      "completion_rate": 62.1,
      "avg_completion_hours": 47.3
    },
    "by_category": {
      "backend": 34,
      "frontend": 21,
      "devops": 15,
      "design": 10,
      "docs": 7
    },
    "recent_activity": [
      { "date": "2025-05-08", "created": 5, "completed": 3 },
      { "date": "2025-05-09", "created": 2, "completed": 4 },
      { "date": "2025-05-10", "created": 7, "completed": 2 }
    ]
  },
  "meta": {
    "cached": true,
    "cache_ttl": 300,
    "generated_at": "2025-05-10T09:15:33+00:00"
  }
}
```

### Validation Error Response (422)

Compilant with RFC 9457:
```json
{
  "message": "The given data was invalid.",
  "errors": {
    "due_date": ["Due date must be in the future."],
    "priority": ["The selected priority is invalid."]
  }
}
```