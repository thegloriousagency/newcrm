<?php

namespace Tests\Unit;

use App\Domain\Client\Models\Client;
use App\Domain\Project\Models\Project;
use App\Support\HeaderContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Request;
use Tests\TestCase;

class HeaderContextTest extends TestCase
{
    use RefreshDatabase;

    public function test_projects_index_title(): void
    {
        $request = Request::create(route('projects.index'));
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        $context = app(HeaderContext::class)->fromRequest($request);

        $this->assertSame('Projects', $context['title']);
        $this->assertEmpty($context['breadcrumbs']);
    }

    public function test_project_show_breadcrumbs(): void
    {
        $project = Project::factory()->create(['code' => 'PROJ-TEST']);

        $request = Request::create(route('projects.show', $project));
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        $context = app(HeaderContext::class)->fromRequest($request);

        $this->assertSame('Projects', $context['breadcrumbs'][0]['label']);
        $this->assertSame('PROJ-TEST', $context['breadcrumbs'][1]['label']);
    }

    public function test_client_show_breadcrumbs(): void
    {
        $client = Client::factory()->create(['name' => 'Acme']);

        $request = Request::create(route('clients.show', $client));
        $request->setRouteResolver(fn () => app('router')->getRoutes()->match($request));

        $context = app(HeaderContext::class)->fromRequest($request);

        $this->assertSame('Clients', $context['breadcrumbs'][0]['label']);
        $this->assertSame('Acme', $context['breadcrumbs'][1]['label']);
    }
}
