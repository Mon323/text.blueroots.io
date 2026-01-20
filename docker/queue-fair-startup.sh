#!/bin/bash

# Fair Queue Worker Container Startup Script
# This script records the container start time for monitoring

CONTAINER_INFO_FILE="/var/www/storage/queue_fair_container_info.json"
TIMESTAMP=$(date -u +"%Y-%m-%dT%H:%M:%S.%3NZ")
CONTAINER_ID=$(hostname)

echo "Fair queue container starting at: $TIMESTAMP"

cat > "$CONTAINER_INFO_FILE" << EOF
{
    "container_id": "$CONTAINER_ID",
    "started_at": "$TIMESTAMP",
    "created_at": "$(date -u +"%Y-%m-%d %H:%M:%S")",
    "timezone": "UTC",
    "purpose": "nexus-sms-fair-queue-worker",
    "last_updated": "$TIMESTAMP"
}
EOF

echo "Fair queue info written to: $CONTAINER_INFO_FILE"
cat "$CONTAINER_INFO_FILE"

echo "Starting fair queue worker..."

exec php artisan queue:fair-work --jobs-per-customer=10 --sleep=1 --max-memory=1536 --timeout=120 --tries=3
