#!/bin/bash

# Phase 1 Security Implementation Verification Script
# Run this script to verify all Phase 1 changes are in place

echo "============================================"
echo "Phase 1 Security Implementation Verification"
echo "============================================"
echo ""

PASS=0
FAIL=0

# Check if policies exist
echo "Checking Policies..."
for policy in ClientPolicy ProjectPolicy PaymentPolicy ActivityPolicy; do
    if [ -f "app/Policies/$policy.php" ]; then
        echo "✓ $policy exists"
        ((PASS++))
    else
        echo "✗ $policy missing"
        ((FAIL++))
    fi
done
echo ""

# Check if tests exist
echo "Checking Authorization Tests..."
for test in ClientAuthorizationTest ProjectAuthorizationTest PaymentAuthorizationTest ActivityAuthorizationTest FinancialReportAuthorizationTest; do
    if [ -f "tests/Feature/Api/$test.php" ]; then
        echo "✓ $test exists"
        ((PASS++))
    else
        echo "✗ $test missing"
        ((FAIL++))
    fi
done
echo ""

# Check policy registration
echo "Checking Policy Registration..."
if grep -q "ClientPolicy" app/Providers/AuthServiceProvider.php && \
   grep -q "ProjectPolicy" app/Providers/AuthServiceProvider.php && \
   grep -q "PaymentPolicy" app/Providers/AuthServiceProvider.php && \
   grep -q "ActivityPolicy" app/Providers/AuthServiceProvider.php; then
    echo "✓ All policies registered in AuthServiceProvider"
    ((PASS++))
else
    echo "✗ Some policies not registered in AuthServiceProvider"
    ((FAIL++))
fi
echo ""

# Check controller authorization calls
echo "Checking Controller Authorization..."

check_authorize_in_controller() {
    local controller=$1
    local name=$2
    if grep -q "authorize(" "app/Http/Controllers/Api/V1/$controller"; then
        echo "✓ $name has authorize() calls"
        ((PASS++))
    else
        echo "✗ $name missing authorize() calls"
        ((FAIL++))
    fi
}

check_authorize_in_controller "ClientController.php" "ClientController"
check_authorize_in_controller "ProjectController.php" "ProjectController"
check_authorize_in_controller "PaymentController.php" "PaymentController"
check_authorize_in_controller "ActivityController.php" "ActivityController"
echo ""

# Check accessibleTo scoping
echo "Checking Query Scoping..."
if grep -q "accessibleTo" app/Http/Controllers/Api/V1/ClientController.php; then
    echo "✓ ClientController uses accessibleTo()"
    ((PASS++))
else
    echo "✗ ClientController missing accessibleTo()"
    ((FAIL++))
fi

if grep -q "accessibleTo" app/Http/Controllers/Api/V1/ProjectController.php; then
    echo "✓ ProjectController uses accessibleTo()"
    ((PASS++))
else
    echo "✗ ProjectController missing accessibleTo()"
    ((FAIL++))
fi

if grep -q "accessibleTo" app/Http/Controllers/Api/V1/FinancialReportController.php; then
    echo "✓ FinancialReportController uses accessibleTo()"
    ((PASS++))
else
    echo "✗ FinancialReportController missing accessibleTo()"
    ((FAIL++))
fi
echo ""

# Summary
echo "============================================"
echo "Verification Summary"
echo "============================================"
echo "Passed: $PASS"
echo "Failed: $FAIL"
echo ""

if [ $FAIL -eq 0 ]; then
    echo "✓ All Phase 1 changes verified successfully!"
    echo ""
    echo "Next steps:"
    echo "1. Run tests: ./vendor/bin/phpunit --filter=AuthorizationTest"
    echo "2. Review PHASE_1_IMPLEMENTATION_SUMMARY.md"
    echo "3. Deploy to staging and verify API behavior"
    exit 0
else
    echo "✗ Some Phase 1 changes are missing. Please review the output above."
    exit 1
fi
