#!/bin/bash
# Emergency Recovery Script for Nexus SMS Platform
# Use this if the website goes down and monitoring doesn't fix it

LOG_FILE="/var/log/nexus-emergency-recovery.log"

log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

log_message "🚨 EMERGENCY RECOVERY STARTED"

cd /opt/nexus-sms/nexus-sms

# Step 1: Check if containers are running
log_message "Step 1: Checking container status..."
docker-compose ps

# Step 2: Stop system nginx if it's running
log_message "Step 2: Stopping system nginx..."
sudo systemctl stop nginx

# Step 3: Restart all Docker services
log_message "Step 3: Restarting all Docker services..."
docker-compose down
sleep 5
docker-compose up -d

# Step 4: Wait for services to start
log_message "Step 4: Waiting for services to start..."
sleep 30

# Step 5: Check website
log_message "Step 5: Testing website..."
HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" https://text.blueroots.io)

if [ "$HTTP_CODE" = "200" ]; then
    log_message "✅ SUCCESS: Website is back online (HTTP $HTTP_CODE)"
else
    log_message "❌ FAILED: Website still down (HTTP $HTTP_CODE)"
    log_message "Manual intervention required"
fi

log_message "🚨 EMERGENCY RECOVERY COMPLETED"