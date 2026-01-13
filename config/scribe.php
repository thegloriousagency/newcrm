<?php

return [
    'type' => 'laravel',
    'static' => [
        'output_path' => 'public/docs',
    ],
    'openapi' => [
        'enabled' => true,
        'output_path' => 'public/openapi.yaml',
    ],
    'auth' => [
        'enabled' => true,
        'in' => 'bearer',
        'name' => 'token',
        'use_value' => env('SCRIBE_AUTH_TOKEN'),
        'placeholder' => '{YOUR_AUTH_TOKEN}',
        'extra_info' => 'You can retrieve an API token by making a POST request to `/api/v1/tokens`.',
    ],
    'strategies' => [
        'metadata' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\Metadata\\GetFromDocBlocks::class,
        ],
        'urlParameters' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\UrlParameters\\GetFromLaravelAPI::class,
        ],
        'queryParameters' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\QueryParameters\\GetFromQueryParamTag::class,
        ],
        'headers' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\Headers\\GetFromRouteRules::class,
        ],
        'bodyParameters' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\BodyParameters\\GetFromFormRequest::class,
        ],
        'responses' => [
            \Knuckles\\Scribe\\Extracting\\Strategies\\Responses\\UseTransformerTags::class,
            \Knuckles\\Scribe\\Extracting\\Strategies\\Responses\\UseResponseTag::class,
            \Knuckles\\Scribe\\Extracting\\Strategies\\Responses\\UseResponseFileTag::class,
            \Knuckles\\Scribe\\Extracting\\Strategies\\Responses\\UseApiResourceTags::class,
            \Knuckles\\Scribe\\Extracting\\Strategies\\Responses\\ResponseCalls::class,
        ],
    ],
    'fractal' => [
        'serializer' => null,
    ],
    'routeMatcher' => \Knuckles\\Scribe\\Matching\\RouteMatcher::class,
    'routes' => [
        [
            'match' => [
                'prefixes' => ['api/v1/*'],
                'domains' => ['*'],
                'versions' => ['v1'],
            ],
            'include' => [
                'api/v1/*',
            ],
            'exclude' => [
                // 'api/v1/health', // Keep health endpoint public
            ],
            'apply' => [
                'headers' => [
                    'Content-Type' => 'application/json',
                    'Accept' => 'application/json',
                ],
                'response_calls' => [
                    'methods' => ['GET'],
                    'config' => [
                        'app.env' => 'documentation',
                    ],
                    'queryParams' => [],
                    'bodyParams' => [],
                ],
            ],
        ],
    ],
    'groups' => [
        'default' => 'API Endpoints',
        'automatic' => true,
    ],
    'examples' => [
        'languages' => [
            'bash',
            'javascript',
        ],
        'default' => 'bash',
    ],
    'logo' => false,
    'last_updated' => 'Last updated: {date:F j, Y}',
    'intro_text' => <<<'INTRO'
# CRM API v1 Documentation

Welcome to the CRM API v1 documentation. This API provides comprehensive access to manage clients, projects, tasks, payments, and webhooks for your CRM system.

## Authentication

All API endpoints require authentication using Bearer tokens. You can generate tokens via the `/api/v1/tokens` endpoint.

## Advanced Features

- **Idempotency**: POST endpoints support `Idempotency-Key` header to prevent duplicate operations
- **Webhooks**: Real-time event notifications with HMAC-SHA256 signature verification
- **Bulk Operations**: Efficient batch updates for tasks and projects
- **Rate Limiting**: Tiered rate limits for different endpoint categories

## Error Handling

All error responses follow a standardized format with error codes for programmatic handling.

## Base URL

- Production: `https://your-domain.test/api/v1`
- Development: `http://localhost:8000/api/v1`

INTRO
    ,
    'try_it_out' => [
        'enabled' => true,
        'base_url' => null,
        'use_csrf' => false,
        'csrf_url' => '/sanctum/csrf-cookie',
    ],
    'sort' => 'alphabetical',
];