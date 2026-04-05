# Distributed System - Setup Instructions

## Overview

This project is a distributed system composed of two Laravel microservices, each running in its own Docker environment:

| Service           | PHP Version | Port (Web) | Port (DB)  |
|-------------------|-------------|------------|------------|
| **user-service**    | 8.3         | 8000       | 3307       |
| **license-service** | 8.4         | 8001       | 3306       |

Each service has its own Nginx web server and MySQL 8.0 database.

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

### 3. Build and Start the Services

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

### 4. Install Dependencies and Set Up the Application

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

---

## Accessing the Services

| Service         | URL                        |
|-----------------|----------------------------|
| User Service    | http://localhost:8000      |
| License Service | http://localhost:8001      |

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
├── user-service/          # User management microservice (PHP 8.3)
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── entrypoint.sh
│   ├── docker/nginx/      # Nginx configuration
│   ├── app/               # Laravel application code
│   ├── routes/            # Route definitions
│   ├── database/          # Migrations, seeders, factories
│   └── ...
├── license-service/       # License management microservice (PHP 8.4)
│   ├── Dockerfile
│   ├── docker-compose.yml
│   ├── docker/nginx/      # Nginx configuration
│   ├── app/               # Laravel application code
│   ├── routes/            # Route definitions
│   ├── database/          # Migrations, seeders, factories
│   └── ...
└── INSTRUCTIONS.md
```

---

## Troubleshooting

- **Port conflicts:** Ensure ports 8000, 8001, 3306, and 3307 are not in use by other processes.
- **Permission errors:** The user-service entrypoint script automatically fixes storage/cache permissions. If you still see issues, run:
  ```bash
  docker exec -it laravel_app_user chown -R www-data:www-data /var/www/storage /var/www/bootstrap/cache
  ```
- **Database connection refused:** Wait a few seconds after `docker compose up` for MySQL to fully initialize, then retry migrations.
