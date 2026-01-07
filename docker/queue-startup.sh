#!/bin/bash

# Queue Container Startup Script
# This script records the container start time for dashboard monitoring

CONTAINER_INFO_FILE="/var/www/storage/queue_container_info.json"
TIMESTAMP=$(date -u +"%Y-%m-%dT%H:%M:%S.%3NZ")
CONTAINER_ID=$(hostname)

echo "🚀 Queue container starting at: $TIMESTAMP"

# Create container info file with start time and metadata
cat > "$CONTAINER_INFO_FILE" << EOF
{
    "container_id": "$CONTAINER_ID",
    "started_at": "$TIMESTAMP",
    "created_at": "$(date -u +"%Y-%m-%d %H:%M:%S")",
    "timezone": "UTC",
    "purpose": "nexus-sms-queue-worker",
    "auto_restart_disabled": true,
    "last_updated": "$TIMESTAMP"
}
EOF

echo "✅ Container info written to: $CONTAINER_INFO_FILE"
cat "$CONTAINER_INFO_FILE"

echo "🎯 Starting queue worker without max-time parameter..."

# Execute the original queue worker command
# Process default, sms, and delivery-reports queues
exec php artisan queue:work redis --queue=default,sms,delivery-reports --sleep=3 --tries=3 --daemon