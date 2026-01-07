#!/bin/bash

# Wait for dependencies if needed
echo "Starting entrypoint..."

# Update locate database if plocate is installed
if command -v updatedb &> /dev/null; then
    echo "Updating locate database..."
    updatedb &
fi

# Set up cron if needed
if [ -f /var/www/storage/cron/crontab ]; then
    echo "Setting up cron..."
    crontab /var/www/storage/cron/crontab
fi

# Start supervisor
echo "Starting supervisor..."
exec /usr/bin/supervisord -c /etc/supervisor/conf.d/supervisord.conf
