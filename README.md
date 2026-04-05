# Distributed System - Setup Instructions

## Overview

This project is a distributed system composed of Laravel microservices, each running in its own Docker environment:

| Service               | PHP Version | Port (Web) | Port (DB)  | Description                          |
|-----------------------|-------------|------------|------------|--------------------------------------|
| **user-service**       | 8.3         | 8000       | 3307       | User management (CRUD)              |
| **license-service**    | 8.4         | 8001       | 3306       | License/course management           |
| **aggregator-service** | 8.3         | 8002       | —          | BFF — merges user + license data    |
| **frontend**           | —           | 3000       | —          | Vue.js SPA (Progress Report UI)     |
| **api-gateway**        | —           | 8080       | —          | Nginx reverse proxy (entry point)   |

Each microservice has its own Nginx web server. User and License services have MySQL 8.0 databases. The Aggregator service is stateless (no database). The API Gateway acts as the single entry point, routing requests to the appropriate service.

---

## Prerequisites

- [Docker](https://docs.docker.com/get-docker/) and [Docker Compose](https://docs.docker.com/compose/install/)
- Git

---

## Getting Started

### 1. Clone the Repository

```bash
git clone <repository-url>
cd distributedSystem
```

### 2. Configure Environment Variables

Copy the example environment file for each service and update as needed:

```bash
cp user-service/.env.example user-service/.env
cp license-service/.env.example license-service/.env
```

Update the `.env` files with the correct database credentials to match Docker:

**user-service/.env**
```
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=root
```

**license-service/.env**
```
DB_CONNECTION=mysql
DB_HOST=db
DB_PORT=3306
DB_DATABASE=laravel
DB_USERNAME=root
DB_PASSWORD=root
```

### 3. Create the Shared Docker Network

```bash
docker network create distributed_shared
```

### 4. Build and Start the Services

**User Service:**
```bash
cd user-service
docker compose up -d --build
```

**License Service:**
```bash
cd license-service
docker compose up -d --build
```

**Aggregator Service:**
```bash
cd aggregator-service
docker compose up -d --build
```

**Frontend:**
```bash
cd frontend
docker compose up -d --build
```

**API Gateway:**
```bash
cd api-gateway
docker compose up -d
```

### 5. Install Dependencies and Set Up the Application

Run these commands inside each service's app container.

**User Service:**
```bash
docker exec -it laravel_app_user composer install
docker exec -it laravel_app_user php artisan key:generate
docker exec -it laravel_app_user php artisan migrate
```

**License Service:**
```bash
docker exec -it laravel_app_license composer install
docker exec -it laravel_app_license php artisan key:generate
docker exec -it laravel_app_license php artisan migrate
```

**Aggregator Service:**
```bash
docker exec -it laravel_app_aggregator composer install
docker exec -it laravel_app_aggregator php artisan key:generate
```

---

## Accessing the Services

All traffic should go through the **API Gateway** at `http://localhost:8080`.

| Service              | Direct URL                              | Via Gateway                                |
|----------------------|-----------------------------------------|--------------------------------------------|
| Frontend (SPA)       | http://localhost:3000                   | http://localhost:8080                      |
| User Service         | http://localhost:8000/api/users         | http://localhost:8080/api/users            |
| License Service      | http://localhost:8001/api/licenses      | http://localhost:8080/api/licenses         |
| Progress Report (JSON)| http://localhost:8002/api/reports/progress | http://localhost:8080/api/reports/progress |
| Progress Report (HTML)| http://localhost:8000/progress-report  | http://localhost:8080/progress-report      |
| Service Health Check | http://localhost:8002/api/health        | http://localhost:8080/api/health           |
| Gateway Health       | —                                       | http://localhost:8080/health               |

---

## API Gateway

The API Gateway is an Nginx-based reverse proxy that serves as the single entry point for all client requests.

### Routing

| Route                  | Upstream Service              |
|------------------------|-------------------------------|
| `/api/users`           | User Service (8000)           |
| `/api/licenses`        | License Service (8001)        |
| `/api/reports/*`       | Aggregator Service (8002)     |
| `/api/health`          | Aggregator Service (8002)     |
| `/progress-report`     | User Service (HTML BFF)       |
| `/health`              | Gateway health check          |
| `/` (everything else)  | Frontend SPA (3000)           |

### Rate Limiting

| Zone       | Rate           | Burst | Applied To            |
|------------|----------------|-------|-----------------------|
| `api_limit`| 10 req/s per IP| 20    | `/api/users`, `/api/licenses`, `/api/reports/*`, `/api/health` |
| `web_limit`| 5 req/s per IP | 10    | `/progress-report`    |

Requests exceeding the rate limit receive a `429 Too Many Requests` response.

### Security Headers

The gateway adds the following headers to all responses:

- `X-Content-Type-Options: nosniff`
- `X-Frame-Options: DENY`
- `X-XSS-Protection: 1; mode=block`
- `Referrer-Policy: strict-origin-when-cross-origin`
- Server version is hidden (`server_tokens off`)

### CORS

CORS is enabled on all `/api/*` routes with:
- `Access-Control-Allow-Origin: *`
- `Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS`
- `Access-Control-Allow-Headers: Authorization, Content-Type`

---

## Aggregator Service (BFF)

The Aggregator Service is a stateless Backend-for-Frontend that consolidates data from the User Service and License Service into unified API responses.

### Endpoints

| Method | Route                     | Description                                      |
|--------|---------------------------|--------------------------------------------------|
| GET    | `/api/reports/progress`   | Merged user + license progress report (JSON)     |
| GET    | `/api/health`             | Health check for upstream services               |

### Progress Report Parameters

| Parameter     | Type   | Description                                          |
|---------------|--------|------------------------------------------------------|
| `name`        | string | Filter by user name (partial match)                  |
| `email`       | string | Filter by user email (partial match)                 |
| `status`      | string | Filter by license status (`not_started`, `in_progress`, `completed`) |
| `course_name` | string | Filter by course name (partial match)                |
| `sort_by`     | string | Sort field: `user_name`, `user_email`, `course_name`, `progress`, `status`, `enrolled_at`, `completed_at` |
| `sort_dir`    | string | Sort direction: `asc` or `desc` (default: `desc`)   |
| `per_page`    | int    | Results per page (default: 15)                       |
| `page`        | int    | Page number (default: 1)                             |

### Data Flow

```
Client Request
    ↓
API Gateway (:8080/api/reports/progress)
    ↓
Aggregator Service (:8002)
    ├── GET → User Service (:8000/api/users)
    └── GET → License Service (:8001/api/licenses)
    ↓
Merge user + license data
    ↓
JSON Response
```

### Health Check Response

```json
{
  "status": "ok",
  "services": {
    "user_service": "up",
    "license_service": "up"
  }
}
```

---

## Frontend (Vue.js SPA)

The frontend is a standalone Vue.js single-page application that replaces the server-rendered Blade template.

- **Tech**: Vue 3 + Vite
- **Port**: 3000 (direct), or served via API Gateway at `http://localhost:8080`
- **API calls**: Proxied through the API Gateway to the Aggregator Service

### Features

- Filter by user name, email, course name, and status
- Sortable columns (click column headers)
- Pagination
- Progress bars with percentage display
- Color-coded status badges
- Responsive layout
- Loading and error states

### Local Development

```bash
cd frontend
npm install
npm run dev    # http://localhost:5173 (proxies /api to gateway at :8080)
```

### Production (Docker)

```bash
cd frontend
docker compose up -d --build   # http://localhost:3000
```

---

## Useful Commands

```bash
# View running containers
docker ps

# View logs for a service
docker compose logs -f

# Stop all containers for a service
docker compose down

# Rebuild containers after Dockerfile changes
docker compose up -d --build

# Run artisan commands (example: user-service)
docker exec -it laravel_app_user php artisan <command>

# Access the app container shell
docker exec -it laravel_app_user bash
```

---

## Project Structure

```
distributedSystem/
├── api-gateway/               # Nginx reverse proxy (Port 8080)
│   ├── docker-compose.yml
│   └── nginx/
│       ├── nginx.conf         # Main config: rate limiting, security, timeouts
│       └── conf.d/
│           └── default.conf   # Routing rules to upstream services
├── user-service/              # User management microservice (PHP 8.3, Port 8000)
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── entrypoint.sh
│   ├── docker/nginx/          # Nginx configuration
│   ├── app/                   # Laravel application code
│   ├── routes/                # Route definitions
│   ├── database/              # Migrations, seeders, factories
│   └── ...
├── license-service/           # License management microservice (PHP 8.4, Port 8001)
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── docker/nginx/          # Nginx configuration
│   ├── app/                   # Laravel application code
│   ├── routes/                # Route definitions
│   ├── database/              # Migrations, seeders, factories
│   └── ...
├── aggregator-service/        # BFF / Data aggregation service (PHP 8.3, Port 8002)
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── entrypoint.sh
│   ├── docker/nginx/          # Nginx configuration
│   ├── app/                   # Laravel application code
│   ├── routes/                # API route definitions
│   └── ...
├── frontend/                  # Vue.js SPA (Port 3000)
│   ├── Dockerfile             # Multi-stage: build + Nginx
│   ├── docker-compose.yml
│   ├── src/
│   │   ├── components/        # FilterBar, ProgressTable, PaginationBar
│   │   ├── services/          # API client (api.js)
│   │   ├── App.vue            # Main application component
│   │   └── main.js            # Entry point
│   ├── vite.config.js
│   └── package.json
├── architecture.md
└── README.md
```

---

## Troubleshooting

- **Port conflicts:** Ensure ports 3000, 8000, 8001, 8002, 8080, 3306, and 3307 are not in use by other processes.
- **Network not found:** If you see a "network distributed_shared not found" error, run `docker network create distributed_shared` first.
- **Permission errors:** The user-service entrypoint script automatically fixes storage/cache permissions. If you still see issues, run:
  ```bash
  docker exec -it laravel_app_user chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
  ```
- **Database connection refused:** Wait a few seconds after `docker compose up` for MySQL to fully initialize, then retry migrations.
