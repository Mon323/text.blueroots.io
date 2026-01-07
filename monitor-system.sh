#!/bin/bash
# Nexus SMS System Health Monitor
# Created: September 16, 2025

LOG_FILE="/var/log/nexus-monitor.log"
ALERT_EMAIL="jefferson@heimdallstrategy.com"

log_message() {
    echo "[$(date '+%Y-%m-%d %H:%M:%S')] $1" | tee -a "$LOG_FILE"
}

check_website() {
    log_message "Checking website accessibility..."

    # Check HTTPS response
    HTTP_CODE=$(curl -s -o /dev/null -w "%{http_code}" https://text.blueroots.io)

    if [ "$HTTP_CODE" != "200" ]; then
        log_message "❌ ALERT: Website returning HTTP $HTTP_CODE"

        # Try to restart nginx container
        log_message "Attempting to restart nginx container..."
        cd /opt/nexus-sms/nexus-sms
        docker-compose restart webserver

        # Wait and recheck
        sleep 30
        HTTP_CODE_RETRY=$(curl -s -o /dev/null -w "%{http_code}" https://text.blueroots.io)

        if [ "$HTTP_CODE_RETRY" != "200" ]; then
            log_message "❌ CRITICAL: Website still down after restart attempt"
            # Send alert (if mail is configured)
            # echo "Website down: HTTP $HTTP_CODE_RETRY" | mail -s "URGENT: text.blueroots.io DOWN" "$ALERT_EMAIL"
        else
            log_message "✅ Website recovered after restart"
        fi
    else
        log_message "✅ Website healthy (HTTP 200)"
    fi
}

check_containers() {
    log_message "Checking Docker containers..."

    cd /opt/nexus-sms/nexus-sms

    # Required containers
    REQUIRED_CONTAINERS=("nexus-sms-app-prod" "nexus-sms-nginx-prod" "nexus-sms-mysql-prod" "nexus-sms-redis-prod" "nexus-sms-queue-prod")

    for container in "${REQUIRED_CONTAINERS[@]}"; do
        STATUS=$(docker inspect -f '{{.State.Status}}' "$container" 2>/dev/null)

        if [ "$STATUS" != "running" ]; then
            log_message "❌ ALERT: Container $container is $STATUS"

            # Try to restart the container
            log_message "Attempting to restart $container..."
            docker-compose restart $(echo "$container" | sed 's/nexus-sms-\(.*\)-prod/\1/' | sed 's/webserver/nginx/')

            sleep 10
            NEW_STATUS=$(docker inspect -f '{{.State.Status}}' "$container" 2>/dev/null)

            if [ "$NEW_STATUS" = "running" ]; then
                log_message "✅ Container $container recovered"
            else
                log_message "❌ CRITICAL: Container $container failed to restart"
            fi
        else
            log_message "✅ Container $container is running"
        fi
    done
}

check_disk_space() {
    DISK_USAGE=$(df / | awk 'NR==2 {print $5}' | sed 's/%//')

    if [ "$DISK_USAGE" -gt 85 ]; then
        log_message "⚠️  WARNING: Disk usage at ${DISK_USAGE}%"
    else
        log_message "✅ Disk usage: ${DISK_USAGE}%"
    fi
}

# Main monitoring routine
main() {
    log_message "=== Starting System Health Check ==="

    check_website
    check_containers
    check_disk_space

    log_message "=== Health Check Complete ===\n"
}

# Run the monitoring
main