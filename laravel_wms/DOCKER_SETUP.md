# Docker Setup for Laravel WMS

This docker-compose configuration provides a complete containerized environment for the Laravel WMS application.

## Services Included

- **app**: PHP 8.2-FPM application container
- **mysql**: MySQL 8.0 database service
- **web**: Nginx reverse proxy (exposes public folder on port 8000)

## Prerequisites

- Docker and Docker Compose installed
- Port 8000 and 3306 available on your system

## Quick Start

### 1. Prepare Environment Variables

Copy the Docker environment file:
```bash
cp .env.docker .env
```

Or set your custom values in the `.env` file.

### 2. Build and Start Containers

```bash
docker-compose up -d --build
```

### 3. Generate Application Key

```bash
docker-compose exec app php artisan key:generate
```

### 4. Run Database Migrations

```bash
docker-compose exec app php artisan migrate
```

### 5. Run Database Seeders (optional)

```bash
docker-compose exec app php artisan db:seed
```

### 6. Access the Application

Open your browser and navigate to:
```
http://localhost:8000
```

## Common Commands

### View logs
```bash
docker-compose logs -f app
```

### Access application container shell
```bash
docker-compose exec app sh
```

### Access database
```bash
docker-compose exec mysql mysql -u root -p db_slicore
```

### Clear caches
```bash
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan view:clear
```

### Stop containers
```bash
docker-compose down
```

### Stop and remove volumes (reset database)
```bash
docker-compose down -v
```

## Folder Structure

- `./public/` - Public assets served by Nginx
- `./app/` - Application source code
- `./storage/` - Logs and temporary files
- `./bootstrap/cache/` - Laravel bootstrap cache

## Database

- **Host**: mysql (internal), localhost (external)
- **Port**: 3306
- **Database**: db_slicore (default)
- **User**: root (default)
- **Password**: root (default)

Change credentials in the `.env` file before building for production use.

## Performance Tips

- Built images are cached after first build
- Composer dependencies are installed during image build
- Node modules are built during container initialization
- Static assets are cached by Nginx for 1 year

## Troubleshooting

### Container won't start
```bash
docker-compose logs app
```

### Permission issues
```bash
docker-compose exec app chown -R www-data:www-data /app
```

### Database connection refused
Ensure MySQL container is running and healthy:
```bash
docker-compose ps
```

### Clear everything and restart
```bash
docker-compose down -v
docker-compose up -d --build
```
