#!/bin/bash

echo "🔧 Setting up test database..."
echo ""
echo "This will create a separate database for tests (crm_mvp_test)"
echo "so that running tests doesn't wipe your development data."
echo ""
echo "Please enter your MySQL root password when prompted:"
echo ""

# Create the test database
mysql -u root -p <<EOF
CREATE DATABASE IF NOT EXISTS crm_mvp_test;
GRANT ALL PRIVILEGES ON crm_mvp_test.* TO 'crm_user'@'localhost';
FLUSH PRIVILEGES;
EOF

if [ $? -eq 0 ]; then
    echo ""
    echo "✓ Test database created successfully!"
    echo ""
    echo "Now you can run tests without losing your dev data:"
    echo "  php artisan test"
    echo ""
else
    echo ""
    echo "❌ Failed to create test database."
    echo ""
    echo "Alternative: Create it manually in MySQL:"
    echo "  mysql -u root -p"
    echo "  CREATE DATABASE crm_mvp_test;"
    echo "  GRANT ALL PRIVILEGES ON crm_mvp_test.* TO 'crm_user'@'localhost';"
    echo "  FLUSH PRIVILEGES;"
    echo ""
fi
