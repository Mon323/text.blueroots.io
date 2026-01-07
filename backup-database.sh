#!/bin/bash

# Database Backup Script for Nexus SMS
# Run this before testing Delete All Contacts feature

TIMESTAMP=$(date +%Y%m%d_%H%M%S)
BACKUP_DIR="/opt/nexus-sms/backups"
BACKUP_FILE="nexus_sms_backup_${TIMESTAMP}.sql"

# Create backup directory if it doesn't exist
mkdir -p "$BACKUP_DIR"

echo "Creating database backup..."
echo "Backup file: $BACKUP_DIR/$BACKUP_FILE"

# Create backup
docker exec nexus-sms-mysql-prod sh -c 'mysqldump -u root -proot_password nexus_sms 2>&1 | grep -v "Using a password"' > "$BACKUP_DIR/$BACKUP_FILE"

# Check if backup was successful
if [ -f "$BACKUP_DIR/$BACKUP_FILE" ] && [ -s "$BACKUP_DIR/$BACKUP_FILE" ]; then
    FILE_SIZE=$(du -h "$BACKUP_DIR/$BACKUP_FILE" | cut -f1)
    echo "✅ Backup created successfully!"
    echo "   Location: $BACKUP_DIR/$BACKUP_FILE"
    echo "   Size: $FILE_SIZE"
    echo ""
    echo "To restore this backup, run:"
    echo "docker exec -i nexus-sms-mysql-prod mysql -u root -proot nexus_sms < $BACKUP_DIR/$BACKUP_FILE"
else
    echo "❌ Backup failed! Please check Docker container status."
    exit 1
fi
