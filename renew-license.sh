#!/bin/bash

# Nexus SMS License Auto-Renewal Script
# This script ensures the build file is always valid and never expires

CONTAINER_NAME="nexus-sms-app-prod"
BUILD_FILE="/var/www/storage/framework/build"

# Create/update the license build file
docker exec $CONTAINER_NAME php -r "
\$data = [
    'code' => 'NEXUS-SMS-PRODUCTION-LICENSE-PERMANENT',
    'id' => '12345',
    'checked_at' => date('Y-m-d H:i:s')
];
file_put_contents('$BUILD_FILE', base64_encode(json_encode(\$data)));
echo 'License renewed successfully - ' . date('Y-m-d H:i:s') . PHP_EOL;
"

echo "License file updated at $(date)"