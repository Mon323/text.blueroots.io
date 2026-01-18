#!/bin/bash

set -e

echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Nexus SMS - E2E Testing Setup"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""

# Check we're in the right directory
if [ ! -f "artisan" ]; then
    echo "Error: Must run from Laravel root directory"
    exit 1
fi

# 1. Create directories
echo "Creating directories..."
mkdir -p storage/tests
chmod -R 777 storage/tests
mkdir -p tests
echo "✓ Directories created"

# 2. Copy config template
echo "Creating config file..."
if [ ! -f "tests/e2e.config.json" ]; then
    if [ -f "tests/e2e.config.example.json" ]; then
        cp tests/e2e.config.example.json tests/e2e.config.json
        chmod 600 tests/e2e.config.json
        echo "✓ Config created from example"
        echo ""
        echo "⚠️  IMPORTANT: Edit tests/e2e.config.json with your settings:"
        echo "   - Test account credentials"
        echo "   - Test phone numbers"
        echo "   - Email recipients"
    else
        echo "✗ Config example not found. Please create manually."
    fi
else
    echo "✓ Config already exists"
fi

# 3. Run migrations
echo "Running migrations..."
docker compose exec app php artisan migrate --force
echo "✓ Migrations complete"

# 4. Create test customer account
echo "Creating test customer account..."
docker compose exec app php artisan tinker <<'EOF'
$user = App\Models\User::where('email', 'test@e2e-automation.local')->first();
if (!$user) {
    $user = new App\Models\User([
        'email' => 'test@e2e-automation.local',
        'password' => Hash::make('SecureTestPassword123!'),
        'first_name' => 'E2E',
        'last_name' => 'Test Customer',
        'status' => 'active',
        'is_test_data' => true,
        'sms_balance' => 999999
    ]);
    $user->save();
    echo "Test customer created: ID {$user->id}\n";
} else {
    echo "Test customer already exists: ID {$user->id}\n";
}
EOF
echo "✓ Test customer ready"

# 5. Laravel scheduler check
echo "Checking Laravel scheduler..."
if ! crontab -l 2>/dev/null | grep -q "schedule:run"; then
    echo "⚠️  WARNING: Laravel scheduler not found in cron"
    echo "   Add this to crontab: * * * * * cd $PWD && docker compose exec app php artisan schedule:run >> /dev/null 2>&1"
    echo "   Or run: (crontab -l 2>/dev/null; echo \"* * * * * cd $PWD && docker compose exec app php artisan schedule:run >> /dev/null 2>&1\") | crontab -"
else
    echo "✓ Laravel scheduler already configured"
fi

# 6. Test configuration
echo ""
echo "Testing configuration..."
docker compose exec app php artisan test:e2e --help > /dev/null 2>&1
if [ $? -eq 0 ]; then
    echo "✓ Artisan commands registered"
else
    echo "✗ Artisan commands not found"
    exit 1
fi

echo ""
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo "Setup Complete!"
echo "━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━━"
echo ""
echo "Next steps:"
echo "1. Edit tests/e2e.config.json with your settings"
echo "2. Run: docker compose exec app php artisan test:e2e --verbose"
echo ""
echo "Scheduled jobs (via Laravel Scheduler):"
echo "- Daily tests: 2:00 AM UTC"
echo "- Hourly cleanup: Every hour"
echo ""
