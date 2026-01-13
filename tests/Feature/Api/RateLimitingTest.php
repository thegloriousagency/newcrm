<?php

namespace Tests\Feature\Api;

use Illuminate\Routing\Route as RouteObject;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class RateLimitingTest extends TestCase
{
    public function test_health_route_has_dedicated_throttle(): void
    {
        $route = $this->findRoute('api/v1/health', 'GET');
        $middleware = $route->gatherMiddleware();

        $this->assertContains('throttle:health', $middleware);
        $this->assertNotContains('throttle:api', $middleware);
    }

    public function test_report_routes_have_reports_throttle(): void
    {
        $reportRoutes = [
            'api/v1/reports/summary',
            'api/v1/reports/financials/by-client',
            'api/v1/reports/tasks/completion-rate',
            'api/v1/reports/financials/monthly',
            'api/v1/reports/financials/outstanding',
            'api/v1/reports/financials/summary',
        ];

        foreach ($reportRoutes as $uri) {
            $route = $this->findRoute($uri, 'GET');
            $middleware = $route->gatherMiddleware();

            $this->assertContains('throttle:reports', $middleware, "Missing reports throttle for {$uri}");
        }
    }

    private function findRoute(string $uri, string $method): RouteObject
    {
        $route = collect(Route::getRoutes())->first(function (RouteObject $route) use ($uri, $method) {
            return $route->uri() === $uri && in_array($method, $route->methods(), true);
        });

        if (! $route) {
            $this->fail("Route not found for {$method} {$uri}");
        }

        return $route;
    }
}
