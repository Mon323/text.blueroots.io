#!/bin/bash

echo "🚀 Setting up Nexus SMS with Docker..."

# Check if Docker is running
if ! docker info > /dev/null 2>&1; then
    echo "❌ Docker is not running. Please start Docker and try again."
    exit 1
fi

# Check if Docker Compose is available
if ! command -v docker-compose &> /dev/null; then
    echo "❌ Docker Compose is not installed. Please install Docker Compose and try again."
    exit 1
fi

echo "✅ Docker environment check passed"

# Copy environment file if it doesn't exist
if [ ! -f ".env" ]; then
    echo "📝 Creating .env file from template..."
    cp docker.env.example .env
    echo "✅ .env file created"
else
    echo "✅ .env file already exists"
fi

# Generate application key
echo "🔑 Generating application key..."
docker-compose run --rm app php artisan key:generate

# Build and start containers
echo "🏗️  Building and starting Docker containers..."
docker-compose up -d --build

# Wait for services to be ready
echo "⏳ Waiting for services to be ready..."
sleep 30

# Run database migrations
echo "🗄️  Running database migrations..."
docker-compose exec app php artisan migrate --force

# Run seeders
echo "🌱 Running database seeders..."
docker-compose exec app php artisan db:seed --force

# Clear caches
echo "🧹 Clearing application caches..."
docker-compose exec app php artisan config:clear
docker-compose exec app php artisan cache:clear
docker-compose exec app php artisan view:clear
docker-compose exec app php artisan route:clear

# Set proper permissions
echo "🔐 Setting proper permissions..."
docker-compose exec app chown -R www-data:www-data storage bootstrap/cache
docker-compose exec app chmod -R 755 storage bootstrap/cache

echo ""
echo "🎉 Nexus SMS is now running!"
echo ""
echo "📍 Access your application at: http://localhost:8000"
echo "🗄️  Database: localhost:3306 (nexus_sms)"
echo "🔴 Redis: localhost:6379"
echo ""
echo "📋 Useful commands:"
echo "   View logs: docker-compose logs -f"
echo "   Stop: docker-compose down"
echo "   Restart: docker-compose restart"
echo "   Shell access: docker-compose exec app bash"
echo ""
echo "🔧 To access the application shell:"
echo "   docker-compose exec app bash"
echo ""
echo "📚 For more information, check the README.md file"
