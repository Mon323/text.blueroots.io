# Laravel Storage Permissions Reference

## Critical Writable Directories (777 Required)

All directories below **MUST** have `777` (drwxrwxrwx) permissions for proper operation:

### Storage Framework Directories
```
/var/www/storage/                           # Main storage directory
/var/www/storage/framework/                 # Laravel framework cache
/var/www/storage/framework/cache/           # Application cache
/var/www/storage/framework/sessions/        # User sessions
/var/www/storage/framework/views/           # Compiled Blade templates
/var/www/storage/framework/laravel-excel/   # Excel processing temp files
```

### Storage App Directories
```
/var/www/storage/app/                       # Application storage
/var/www/storage/app/temp/                  # MMS file processing (CRITICAL!)
/var/www/storage/app/imported/              # Imported contact files
/var/www/storage/app/duplicates/            # Duplicate detection files
/var/www/storage/app/public/                # Public storage symlink
/var/www/storage/app/public/inbound_media/  # Inbound MMS media
/var/www/storage/app/purifier/              # HTML purifier cache
/var/www/storage/app/purifier/HTML/         # HTML purifier cache subdirectory
```

### Logs Directories
```
/var/www/storage/logs/                      # Laravel application logs
/var/www/storage/logs/nginx/                # nginx web server logs
/var/www/storage/cron/                      # Cron job logs
```

### Bootstrap Cache Directory
```
/var/www/bootstrap/cache/                   # Laravel bootstrap cache
```

### Public Uploads Directory
```
/var/www/public/uploads/                    # User uploaded files (MMS, avatars, etc.)
```

## Permission Fix Commands

### Inside Container (Preferred Method)
```bash
# Fix all storage permissions
sudo docker exec nexus-sms-app-prod chmod -R 777 /var/www/storage

# Fix bootstrap cache
sudo docker exec nexus-sms-app-prod chmod -R 777 /var/www/bootstrap/cache

# Fix public uploads
sudo docker exec nexus-sms-app-prod chmod -R 777 /var/www/public/uploads
```

### On Host (Alternative)
```bash
cd /opt/nexus-sms/nexus-sms
sudo chmod -R 777 storage
sudo chmod -R 777 bootstrap/cache
sudo chmod -R 777 public/uploads
```

## Verification Commands

### Check Permissions
```bash
# View all storage directory permissions
sudo docker exec nexus-sms-app-prod find /var/www/storage -type d -exec ls -ld {} \;

# Check specific critical directories
sudo docker exec nexus-sms-app-prod ls -ld /var/www/storage/app/temp
sudo docker exec nexus-sms-app-prod ls -ld /var/www/bootstrap/cache
sudo docker exec nexus-sms-app-prod ls -ld /var/www/public/uploads
```

### Test Write Access
```bash
# Test if storage/app is writable
sudo docker exec nexus-sms-app-prod touch /var/www/storage/app/test_write.txt

# Test if temp directory is writable
sudo docker exec nexus-sms-app-prod touch /var/www/storage/app/temp/test_write.txt

# Test if bootstrap cache is writable
sudo docker exec nexus-sms-app-prod touch /var/www/bootstrap/cache/test_write.txt
```

## Why These Permissions Are Required

### storage/app/temp/ (MMS Processing)
- **Purpose**: Temporary storage for MMS image/video/audio processing
- **Used By**: `app/Services/MmsFileProcessor.php` (line 96)
- **Impact**: MMS campaigns will fail with "Files could not be processed properly" error
- **Fixed**: 2026-01-08

### storage/framework/views/ (Blade Templates)
- **Purpose**: Compiled PHP from Blade templates
- **Used By**: Laravel view engine
- **Impact**: 500 errors on page loads, stale cached views
- **Cleared**: `php artisan view:clear`

### storage/framework/sessions/ (User Sessions)
- **Purpose**: Server-side session storage
- **Used By**: Laravel session driver
- **Impact**: Users can't log in, session data not saved

### storage/framework/cache/ (Application Cache)
- **Purpose**: Application-level cache
- **Used By**: Laravel cache driver
- **Impact**: Performance degradation, cache errors

### storage/logs/ (Application Logs)
- **Purpose**: Laravel application and nginx logs
- **Used By**: Laravel logging, nginx access/error logs
- **Impact**: Cannot write error logs, debugging impossible

### bootstrap/cache/ (Bootstrap Cache)
- **Purpose**: Cached config, routes, services
- **Used By**: Laravel bootstrap process
- **Impact**: Application won't start, cached config not updated

### public/uploads/ (User Files)
- **Purpose**: Uploaded files (MMS media, profile pictures, campaign files)
- **Used By**: Multiple controllers (CampaignController, ProfileController, etc.)
- **Impact**: File uploads fail, MMS fallback storage fails

### storage/app/imported/ (Contact Imports)
- **Purpose**: Temporary storage for CSV/Excel contact imports
- **Used By**: Contact import processor
- **Impact**: Bulk contact imports fail

### storage/app/duplicates/ (Duplicate Detection)
- **Purpose**: Duplicate contact detection files
- **Used By**: Campaign duplicate prevention system
- **Impact**: Duplicate detection may fail

## Common Permission Issues

### Issue: "Unable to write in the '/var/www/storage/app/temp' directory"
**Solution**:
```bash
sudo docker exec nexus-sms-app-prod mkdir -p /var/www/storage/app/temp
sudo docker exec nexus-sms-app-prod chmod 777 /var/www/storage/app/temp
```

### Issue: Blade templates not updating after code changes
**Solution**:
```bash
# Clear compiled views
sudo docker exec nexus-sms-app-prod rm -rf /var/www/storage/framework/views/*.php
sudo docker exec nexus-sms-app-prod php artisan view:clear

# If still cached, restart container
sudo docker restart nexus-sms-app-prod
```

### Issue: File upload fails
**Solution**:
```bash
sudo docker exec nexus-sms-app-prod chmod 777 /var/www/public/uploads
```

## Maintenance Schedule

**Daily**: No action required (permissions persist)

**After Container Rebuild**: Run permission fix commands

**After Code Deployment**: Clear caches and verify permissions
```bash
sudo docker exec nexus-sms-app-prod php artisan view:clear
sudo docker exec nexus-sms-app-prod php artisan cache:clear
sudo docker exec nexus-sms-app-prod php artisan config:clear
```

## Security Note

These 777 permissions are acceptable in a Docker container environment where:
1. Container is isolated from host
2. Only trusted code runs inside container
3. www-data user needs write access for normal operation

For non-containerized deployments, consider using 775 with proper ownership:
```bash
chown -R www-data:www-data storage bootstrap/cache public/uploads
chmod -R 775 storage bootstrap/cache public/uploads
```

---

**Last Updated**: January 8, 2026
**Last Verified**: All directories confirmed writable ✅
