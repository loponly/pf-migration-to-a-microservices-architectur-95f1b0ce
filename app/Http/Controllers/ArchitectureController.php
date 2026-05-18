<?php

namespace App\Http\Controllers;

use Illuminate\Http\JsonResponse;

class ArchitectureController extends \Illuminate\Routing\Controller
{
    /**
     * Return the Phase Zero bounded context and service boundary definitions
     * for the 6amMart microservices migration.
     */
    public function boundedContexts(): JsonResponse
    {
        return response()->json($this->document());
    }

    /**
     * Return ONLY the data ownership map with single-owner validation.
     * Each domain entity (table) must have exactly one owning service.
     * Conflicts are flagged in the response.
     */
    public function dataOwnership(): JsonResponse
    {
        $map = $this->dataOwnershipMap();

        // Build table → owner index and detect conflicts
        $tableOwner    = [];
        $conflicts     = [];

        foreach ($map as $module) {
            foreach ($module['owns_tables'] as $table) {
                if (isset($tableOwner[$table])) {
                    $conflicts[] = [
                        'table'            => $table,
                        'first_owner'      => $tableOwner[$table],
                        'conflicting_owner' => $module['module_slug'],
                    ];
                } else {
                    $tableOwner[$table] = $module['module_slug'];
                }
            }
        }

        // Build entity-level ownership rows
        $entities = [];
        foreach ($map as $module) {
            foreach ($module['owns_tables'] as $table) {
                $entities[] = [
                    'entity'               => $table,
                    'owning_service'       => $module['module_slug'],
                    'owning_service_name'  => $module['module_name'],
                    'bounded_context_id'   => $module['bounded_context_id'],
                    'extraction_status'    => $module['extraction_status'],
                    'consumers'            => $module['reads_from'] ?? [],
                    'data_classification'  => $module['data_classification'],
                    'consistency_model'    => $module['consistency_model'],
                ];
            }
        }

        return response()->json([
            'schema_version'   => '1.0',
            'generated_at'     => now()->toIso8601String(),
            'total_modules'    => count($map),
            'total_entities'   => count($entities),
            'conflict_count'   => count($conflicts),
            'conflicts'        => $conflicts,
            'ownership_map'    => $map,
            'entity_index'     => $entities,
        ]);
    }

    /**
     * Return the full set of cross-service API contracts grouped by owning service.
     */
    public function apiContractsIndex(): JsonResponse
    {
        $contracts = $this->apiContracts();

        // Group by context/service
        $grouped = [];
        foreach ($contracts as $contract) {
            $ctx = $contract['context'];
            if (! isset($grouped[$ctx])) {
                $grouped[$ctx] = [];
            }
            $grouped[$ctx][] = [
                'method'            => $contract['method'],
                'path'              => $contract['path'],
                'response_schema'   => $contract['response'],
                'interaction_type'  => str_starts_with($contract['path'], '/api/v1/')
                    ? 'cross-service'
                    : 'infrastructure',
            ];
        }

        $services = [];
        foreach ($grouped as $service => $endpoints) {
            $services[] = [
                'service'          => $service,
                'endpoint_count'   => count($endpoints),
                'endpoints'        => $endpoints,
            ];
        }

        return response()->json([
            'schema_version'    => '1.0',
            'generated_at'      => now()->toIso8601String(),
            'total_services'    => count($services),
            'total_contracts'   => count($contracts),
            'services'          => $services,
        ]);
    }

    /**
     * Serve the HTML architecture review page.
     */
    public function view(): \Illuminate\View\View
    {
        return view('architecture', ['document' => $this->document()]);
    }

    /**
     * Serve the data ownership HTML page.
     */
    public function dataOwnershipPage(): \Illuminate\View\View
    {
        $map      = $this->dataOwnershipMap();
        $conflicts = [];
        $seen     = [];
        foreach ($map as $module) {
            foreach ($module['owns_tables'] as $table) {
                if (isset($seen[$table])) {
                    $conflicts[] = ['table' => $table, 'owners' => [$seen[$table], $module['module_slug']]];
                } else {
                    $seen[$table] = $module['module_slug'];
                }
            }
        }
        return view('data-ownership', ['map' => $map, 'conflicts' => $conflicts]);
    }

    /**
     * Serve the API contracts HTML page.
     */
    public function apiContractsPage(): \Illuminate\View\View
    {
        $contracts = $this->apiContracts();
        $grouped   = [];
        foreach ($contracts as $contract) {
            $grouped[$contract['context']][] = $contract;
        }
        return view('api-contracts', ['grouped' => $grouped]);
    }

    // -------------------------------------------------------------------------

    private function document(): array
    {
        return [
            'schema_version'   => '1.0',
            'phase'            => 'Phase Zero — Architecture Design',
            'status'           => 'published',
            'published_at'     => '2026-05-18T00:00:00Z',
            'description'      => 'Service boundaries, API contracts, data ownership map, and bounded context definitions for the 6amMart monolith-to-microservices migration using the Strangler Fig pattern.',
            'bounded_contexts' => $this->boundedContextList(),
            'service_boundaries' => $this->serviceBoundaries(),
            'api_contracts'    => $this->apiContracts(),
            'data_ownership_map' => $this->dataOwnershipMap(),
        ];
    }

    // -------------------------------------------------------------------------
    // Bounded Contexts — 13 identified (BC-01..BC-13) + BC-14 (Tax)
    // -------------------------------------------------------------------------

    private function boundedContextList(): array
    {
        return [
            [
                'id'                   => 'BC-01',
                'name'                 => 'Identity & Access',
                'slug'                 => 'identity',
                'extraction_status'    => 'pending',
                'description'          => 'Handles authentication, authorisation, multi-realm user identity, and session lifecycle. Currently served by Laravel Passport, Session Guard, and custom auth_token flows. Target: Keycloak 24+ multi-realm OIDC with ACL adapter bridge.',
                'aggregate_roots'      => ['User', 'Realm', 'OAuthClient', 'Session'],
                'domain_events'        => ['UserRegistered', 'UserLoggedIn', 'TokenIssued', 'TokenRevoked', 'PasswordReset'],
                'external_dependencies' => ['Keycloak 24+', 'Laravel Passport (legacy)'],
                'owns_tables'          => ['users', 'oauth_access_tokens', 'oauth_clients', 'password_resets', 'sessions'],
                'consuming_contexts'   => ['all'],
            ],
            [
                'id'                   => 'BC-02',
                'name'                 => 'Catalog',
                'slug'                 => 'catalog',
                'extraction_status'    => 'pending',
                'description'          => 'Product listings, categories, attribute sets, and digital/physical item classification. Will be augmented by the AI Module for ML-powered catalog analysis and auto-categorisation.',
                'aggregate_roots'      => ['Product', 'Category', 'Attribute', 'ProductVariant'],
                'domain_events'        => ['ProductCreated', 'ProductUpdated', 'ProductDeactivated', 'CategoryMoved'],
                'external_dependencies' => ['AI Module (BC-09)', 'File/Media Module (BC-13)'],
                'owns_tables'          => ['products', 'categories', 'product_attributes', 'product_variants', 'product_translations'],
                'consuming_contexts'   => ['BC-03', 'BC-04', 'BC-09'],
            ],
            [
                'id'                   => 'BC-03',
                'name'                 => 'Order',
                'slug'                 => 'order',
                'extraction_status'    => 'pending',
                'description'          => 'Shopping cart, order lifecycle (placed to confirmed to dispatched to delivered to settled), and order-line ownership. Orchestrates Catalog, Payment, Wallet, and Notification downstream.',
                'aggregate_roots'      => ['Order', 'OrderLine', 'Cart', 'Dispatch'],
                'domain_events'        => ['OrderPlaced', 'OrderConfirmed', 'OrderDispatched', 'OrderDelivered', 'OrderCancelled', 'OrderRefunded'],
                'external_dependencies' => ['Catalog (BC-02)', 'Payment (BC-04)', 'Wallet (BC-05)', 'Notification (BC-06)'],
                'owns_tables'          => ['orders', 'order_details', 'carts', 'cart_items'],
                'consuming_contexts'   => ['BC-04', 'BC-05', 'BC-06', 'BC-11'],
            ],
            [
                'id'                   => 'BC-04',
                'name'                 => 'Payment',
                'slug'                 => 'payment',
                'extraction_status'    => 'pending',
                'description'          => 'Payment intent creation, gateway routing, webhook ingestion, settlement, and refunds. Gateway adapters are already partially extracted into the Gateways Module (BC-10).',
                'aggregate_roots'      => ['PaymentIntent', 'Transaction', 'Refund', 'Settlement'],
                'domain_events'        => ['PaymentInitiated', 'PaymentCaptured', 'PaymentFailed', 'RefundIssued'],
                'external_dependencies' => ['Gateways Module (BC-10)', 'Wallet (BC-05)', 'Order (BC-03)'],
                'owns_tables'          => ['transactions', 'payment_intents', 'refunds'],
                'consuming_contexts'   => ['BC-03', 'BC-05'],
            ],
            [
                'id'                   => 'BC-05',
                'name'                 => 'Wallet',
                'slug'                 => 'wallet',
                'extraction_status'    => 'pending',
                'description'          => 'Internal ledger, credits, loyalty points, vendor earnings, and withdrawal requests. Strong consistency requirement — all mutations must be transactional.',
                'aggregate_roots'      => ['Wallet', 'LedgerEntry', 'WithdrawalRequest'],
                'domain_events'        => ['WalletCredited', 'WalletDebited', 'WithdrawalRequested', 'WithdrawalApproved'],
                'external_dependencies' => ['Payment (BC-04)', 'Order (BC-03)'],
                'owns_tables'          => ['wallets', 'wallet_transactions', 'withdrawal_requests'],
                'consuming_contexts'   => ['BC-03', 'BC-04'],
            ],
            [
                'id'                   => 'BC-06',
                'name'                 => 'Notification',
                'slug'                 => 'notification',
                'extraction_status'    => 'pending',
                'description'          => 'Multi-channel notification dispatch (FCM push, SMS, email, in-app). Consumers emit events; Notification context subscribes and routes based on user preference and channel availability.',
                'aggregate_roots'      => ['NotificationTemplate', 'NotificationLog', 'UserPreference'],
                'domain_events'        => ['NotificationQueued', 'NotificationSent', 'NotificationFailed'],
                'external_dependencies' => ['FCM', 'Twilio / local SMS gateway', 'Mailgun'],
                'owns_tables'          => ['notification_logs', 'notification_templates', 'user_notification_preferences'],
                'consuming_contexts'   => ['BC-03', 'BC-07', 'BC-11', 'BC-12'],
            ],
            [
                'id'                   => 'BC-07',
                'name'                 => 'Rental Module',
                'slug'                 => 'rental',
                'extraction_status'    => 'active_module',
                'description'          => 'Equipment and vehicle rental flows — booking calendar, availability, pricing rules, and condition reporting. Currently an add-on module inside the monolith.',
                'aggregate_roots'      => ['RentalItem', 'Booking', 'ConditionReport'],
                'domain_events'        => ['ItemListed', 'BookingCreated', 'BookingConfirmed', 'ItemReturned'],
                'external_dependencies' => ['Identity (BC-01)', 'Payment (BC-04)', 'Notification (BC-06)'],
                'owns_tables'          => ['rental_items', 'bookings', 'rental_conditions'],
                'consuming_contexts'   => ['BC-06'],
            ],
            [
                'id'                   => 'BC-08',
                'name'                 => 'Controller Module',
                'slug'                 => 'controller',
                'extraction_status'    => 'active_module',
                'description'          => 'Admin orchestration layer — business rule configuration, zone definitions, commission slabs, and delivery area management. Acts as configuration authority for several downstream contexts.',
                'aggregate_roots'      => ['Zone', 'CommissionSlab', 'BusinessSetting', 'DeliveryArea'],
                'domain_events'        => ['ZoneUpdated', 'CommissionChanged', 'SettingPublished'],
                'external_dependencies' => ['Identity (BC-01)'],
                'owns_tables'          => ['zones', 'commission_configs', 'business_settings', 'delivery_areas'],
                'consuming_contexts'   => ['BC-03', 'BC-11'],
            ],
            [
                'id'                   => 'BC-09',
                'name'                 => 'AI Module',
                'slug'                 => 'ai',
                'extraction_status'    => 'active_module',
                'description'          => 'ML-powered catalog analysis, recommendation engine, and demand forecasting. Implemented via Laravel AI SDK (laravel/ai) in the Central Core prototype. Production extraction targets a Python FastAPI sidecar behind Kong.',
                'aggregate_roots'      => ['AnalysisJob', 'Recommendation', 'ModelVersion'],
                'domain_events'        => ['AnalysisRequested', 'AnalysisCompleted', 'RecommendationsPublished'],
                'external_dependencies' => ['OpenAI API', 'Anthropic API', 'Catalog (BC-02)'],
                'owns_tables'          => ['ai_analysis_jobs', 'ai_recommendations'],
                'consuming_contexts'   => ['BC-02'],
            ],
            [
                'id'                   => 'BC-10',
                'name'                 => 'Gateways Module',
                'slug'                 => 'gateways',
                'extraction_status'    => 'active_module',
                'description'          => 'Payment gateway adapters (Stripe, SSLCommerz, bKash, Nagad, Flutterwave, etc.). Encapsulates gateway-specific webhook formats and normalises them to internal PaymentCaptured / PaymentFailed events.',
                'aggregate_roots'      => ['GatewayConfig', 'WebhookEvent', 'GatewayTransaction'],
                'domain_events'        => ['WebhookReceived', 'GatewayResponseNormalised'],
                'external_dependencies' => ['Stripe', 'SSLCommerz', 'bKash', 'Nagad', 'Flutterwave'],
                'owns_tables'          => ['gateway_configs', 'gateway_webhook_logs'],
                'consuming_contexts'   => ['BC-04'],
            ],
            [
                'id'                   => 'BC-11',
                'name'                 => 'RideShare Module',
                'slug'                 => 'rideshare',
                'extraction_status'    => 'active_module',
                'description'          => 'On-demand ride matching, driver geo-tracking, trip lifecycle, and surge pricing. High-frequency real-time domain — eventual-consistency with compensating sagas for trip cancellations.',
                'aggregate_roots'      => ['Trip', 'DriverProfile', 'RideRequest', 'SurgePricingWindow'],
                'domain_events'        => ['RideRequested', 'DriverMatched', 'TripStarted', 'TripCompleted', 'TripCancelled'],
                'external_dependencies' => ['Identity (BC-01)', 'Payment (BC-04)', 'Notification (BC-06)', 'Maps API'],
                'owns_tables'          => ['trips', 'driver_profiles', 'ride_requests', 'driver_locations'],
                'consuming_contexts'   => ['BC-04', 'BC-06'],
            ],
            [
                'id'                   => 'BC-12',
                'name'                 => 'Reels Module',
                'slug'                 => 'reels',
                'extraction_status'    => 'active_module',
                'description'          => 'Short-form video content for vendor marketing — upload, transcoding pipeline, feed curation, reactions, and vendor analytics. Storage delegated to File/Media context.',
                'aggregate_roots'      => ['Reel', 'ReelReaction', 'FeedCuration'],
                'domain_events'        => ['ReelUploaded', 'ReelTranscoded', 'ReelPublished', 'ReactionAdded'],
                'external_dependencies' => ['File/Media (BC-13)', 'Notification (BC-06)', 'FFmpeg'],
                'owns_tables'          => ['reels', 'reel_reactions', 'reel_views'],
                'consuming_contexts'   => ['BC-06', 'BC-13'],
            ],
            [
                'id'                   => 'BC-13',
                'name'                 => 'File/Media Module',
                'slug'                 => 'file-media',
                'extraction_status'    => 'pending',
                'description'          => 'Centralised blob storage abstraction — upload, CDN URL generation, transcoding delegation, and storage quota enforcement. All other contexts write media via this context, never directly to S3.',
                'aggregate_roots'      => ['MediaAsset', 'StorageQuota', 'TranscodeJob'],
                'domain_events'        => ['AssetUploaded', 'AssetDeleted', 'TranscodeJobQueued', 'CdnUrlInvalidated'],
                'external_dependencies' => ['AWS S3 / local disk', 'CloudFront CDN', 'FFmpeg (via Reels)'],
                'owns_tables'          => ['media_assets', 'storage_quotas', 'transcode_jobs'],
                'consuming_contexts'   => ['BC-02', 'BC-07', 'BC-09', 'BC-12'],
            ],
            [
                'id'                   => 'BC-14',
                'name'                 => 'Tax Module',
                'slug'                 => 'tax',
                'extraction_status'    => 'active_module',
                'description'          => 'Tax rule management, calculation engine, and compliance reporting. Rules are zone-aware and version-stamped for auditability.',
                'aggregate_roots'      => ['TaxRule', 'TaxCalculation', 'TaxReport'],
                'domain_events'        => ['TaxRulePublished', 'TaxCalculated', 'TaxReportGenerated'],
                'external_dependencies' => ['Controller Module (BC-08)', 'Order (BC-03)'],
                'owns_tables'          => ['tax_rules', 'tax_calculations', 'tax_reports'],
                'consuming_contexts'   => ['BC-03'],
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // Service Boundaries
    // -------------------------------------------------------------------------

    private function serviceBoundaries(): array
    {
        return [
            [
                'service'             => 'central-core',
                'role'                => 'Strangler Fig facade — routes all in-flight traffic, enforces auth, and provides the Module Registry and Audit Log. Will shrink as bounded contexts are extracted.',
                'owns_api_prefix'     => ['/health', '/ready', '/live', '/api/v1/auth', '/api/v1/modules', '/api/v1/audit', '/api/v1/architecture'],
                'communication_style' => 'synchronous REST (Kong-proxied)',
                'deployed_as'         => 'Laravel 13 / PHP 8.3 container',
                'persistence'         => 'PostgreSQL (SQLite in dev)',
            ],
            [
                'service'             => 'identity-service',
                'role'                => 'Keycloak 24+ multi-realm OIDC provider with Laravel ACL adapter for legacy token bridge.',
                'owns_api_prefix'     => ['/auth/realms', '/auth/token', '/auth/introspect'],
                'communication_style' => 'synchronous OIDC + internal service account tokens',
                'deployed_as'         => 'Keycloak 24+ (dedicated container / managed)',
                'persistence'         => 'Keycloak internal DB (PostgreSQL)',
            ],
            [
                'service'             => 'kong-api-gateway',
                'role'                => 'Single entry point for all external traffic. Applies rate limiting, auth plugin, circuit breakers, and module-slug-based routing.',
                'owns_api_prefix'     => ['*'],
                'communication_style' => 'reverse proxy + plugin chain',
                'deployed_as'         => 'Kong Gateway (dedicated container)',
                'persistence'         => 'Kong DB (PostgreSQL)',
            ],
            [
                'service'             => 'ai-service',
                'role'                => 'Extracted AI Module — catalog analysis, recommendations, demand forecasting. Currently inline in Central Core; production target is Python FastAPI sidecar.',
                'owns_api_prefix'     => ['/api/v1/ai'],
                'communication_style' => 'synchronous REST (internal); async job queue for heavy inference',
                'deployed_as'         => 'Python FastAPI container (post-extraction)',
                'persistence'         => 'PostgreSQL ai_analysis_jobs table',
            ],
            [
                'service'             => 'rental-service',
                'role'                => 'Rental Module extraction target.',
                'owns_api_prefix'     => ['/api/v1/rental'],
                'communication_style' => 'synchronous REST + domain events via message broker',
                'deployed_as'         => 'Laravel container (post-extraction)',
                'persistence'         => 'PostgreSQL rental_* tables',
            ],
            [
                'service'             => 'rideshare-service',
                'role'                => 'RideShare Module extraction target. High-frequency real-time — will require WebSocket / SSE for driver location updates.',
                'owns_api_prefix'     => ['/api/v1/rideshare'],
                'communication_style' => 'REST + WebSocket + async saga via message broker',
                'deployed_as'         => 'Go or Node.js container (post-extraction, TBD)',
                'persistence'         => 'PostgreSQL trips/driver_locations, Redis for geo-index',
            ],
            [
                'service'             => 'reels-service',
                'role'                => 'Reels Module extraction target. Upload + transcoding pipeline.',
                'owns_api_prefix'     => ['/api/v1/reels'],
                'communication_style' => 'REST + async transcoding queue',
                'deployed_as'         => 'Laravel or Node.js container (post-extraction)',
                'persistence'         => 'PostgreSQL reels_* tables + S3 via File/Media',
            ],
        ];
    }

    // -------------------------------------------------------------------------
    // API Contracts
    // -------------------------------------------------------------------------

    private function apiContracts(): array
    {
        return [
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/health',                                   'response' => '200 {status, service, version}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/ready',                                    'response' => '200 {ready}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/live',                                     'response' => '200 {alive}'],
            ['context' => 'central-core', 'method' => 'POST',   'path' => '/api/v1/auth/token',                        'response' => '200 {access_token, token_type, expires_in}'],
            ['context' => 'central-core', 'method' => 'POST',   'path' => '/api/v1/auth/introspect',                   'response' => '200 {active, sub, realm, roles, exp, correlation_id}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/modules',                           'response' => '200 [{slug, name, internal_url, api_version, is_active}]'],
            ['context' => 'central-core', 'method' => 'POST',   'path' => '/api/v1/modules',                           'response' => '201 {id, slug, name}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/modules/{slug}',                    'response' => '200 {slug, name, capabilities, health_status}'],
            ['context' => 'central-core', 'method' => 'PUT',    'path' => '/api/v1/modules/{slug}',                    'response' => '200 {slug, name, status}'],
            ['context' => 'central-core', 'method' => 'DELETE', 'path' => '/api/v1/modules/{slug}',                    'response' => '204'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/modules/{slug}/routing',            'response' => '200 {slug, internal_url, api_version, health_status, consumed_by}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/audit',                             'response' => '200 [{id, correlation_id, actor, event_type, resource_type, resource_id, payload, created_at}]'],
            ['context' => 'central-core', 'method' => 'POST',   'path' => '/api/v1/audit',                             'response' => '201 {id, event_type, created_at}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/architecture/bounded-contexts',     'response' => '200 {schema_version, phase, bounded_contexts, service_boundaries, api_contracts, data_ownership_map}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/architecture/data-ownership',       'response' => '200 {schema_version, total_modules, total_entities, conflict_count, conflicts, ownership_map, entity_index}'],
            ['context' => 'central-core', 'method' => 'GET',    'path' => '/api/v1/architecture/api-contracts',        'response' => '200 {schema_version, total_services, total_contracts, services}'],
            ['context' => 'ai-service',   'method' => 'POST',   'path' => '/api/v1/ai/catalog/analyze',                'response' => '200 {correlation_id, provider, analysis}'],
        ];
    }

    // -------------------------------------------------------------------------
    // Data Ownership Map — 7 active modules + 7 pending extractions
    // -------------------------------------------------------------------------

    private function dataOwnershipMap(): array
    {
        return [
            // --- Active modules (already extracted or in progress) ---
            [
                'module_slug'          => 'ai',
                'module_name'          => 'AI Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-09',
                'owns_tables'          => ['ai_analysis_jobs', 'ai_recommendations'],
                'reads_from'           => ['products', 'categories'],
                'writes_to'            => ['ai_analysis_jobs', 'ai_recommendations', 'audit_logs'],
                'data_classification'  => 'internal',
                'consistency_model'    => 'eventual',
                'notes'                => 'Currently inline in Central Core via Laravel AI SDK. Extraction target: Python FastAPI sidecar.',
            ],
            [
                'module_slug'          => 'rental',
                'module_name'          => 'Rental Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-07',
                'owns_tables'          => ['rental_items', 'bookings', 'rental_conditions'],
                'reads_from'           => ['users', 'payment_intents'],
                'writes_to'            => ['rental_items', 'bookings', 'rental_conditions', 'transactions'],
                'data_classification'  => 'business',
                'consistency_model'    => 'strong',
                'notes'                => 'Bookings require strong consistency — double-booking prevention via optimistic locking on rental_items.available_from/until.',
            ],
            [
                'module_slug'          => 'controller',
                'module_name'          => 'Controller Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-08',
                'owns_tables'          => ['zones', 'commission_configs', 'business_settings', 'delivery_areas'],
                'reads_from'           => ['users'],
                'writes_to'            => ['zones', 'commission_configs', 'business_settings', 'delivery_areas', 'audit_logs'],
                'data_classification'  => 'configuration',
                'consistency_model'    => 'strong',
                'notes'                => 'Acts as configuration authority. Settings changes are audit-logged and broadcast to consumers via config-updated events.',
            ],
            [
                'module_slug'          => 'tax',
                'module_name'          => 'Tax Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-14',
                'owns_tables'          => ['tax_rules', 'tax_calculations', 'tax_reports'],
                'reads_from'           => ['orders', 'products', 'zones'],
                'writes_to'            => ['tax_calculations', 'tax_reports', 'audit_logs'],
                'data_classification'  => 'financial',
                'consistency_model'    => 'strong',
                'notes'                => 'Tax calculations must be deterministic and auditable. All rule changes are version-stamped.',
            ],
            [
                'module_slug'          => 'rideshare',
                'module_name'          => 'RideShare Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-11',
                'owns_tables'          => ['trips', 'driver_profiles', 'ride_requests', 'driver_locations'],
                'reads_from'           => ['users', 'zones'],
                'writes_to'            => ['trips', 'driver_profiles', 'ride_requests', 'driver_locations', 'transactions'],
                'data_classification'  => 'operational',
                'consistency_model'    => 'eventual',
                'notes'                => 'Driver locations are high-frequency writes — Redis geo-index with async PostgreSQL persistence. Trip state uses saga pattern for cancellation compensations.',
            ],
            [
                'module_slug'          => 'reels',
                'module_name'          => 'Reels Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-12',
                'owns_tables'          => ['reels', 'reel_reactions', 'reel_views'],
                'reads_from'           => ['users', 'media_assets'],
                'writes_to'            => ['reels', 'reel_reactions', 'reel_views', 'transcode_jobs'],
                'data_classification'  => 'content',
                'consistency_model'    => 'eventual',
                'notes'                => 'Transcoding is async — reel status transitions pending to processing to published via job queue events.',
            ],
            [
                'module_slug'          => 'gateways',
                'module_name'          => 'Gateways Module',
                'extraction_status'    => 'active_module',
                'bounded_context_id'   => 'BC-10',
                'owns_tables'          => ['gateway_configs', 'gateway_webhook_logs'],
                'reads_from'           => ['transactions'],
                'writes_to'            => ['gateway_webhook_logs', 'transactions', 'audit_logs'],
                'data_classification'  => 'financial',
                'consistency_model'    => 'strong',
                'notes'                => 'Webhook ingestion is idempotent (event_id dedup). Gateway adapters normalise to internal PaymentCaptured/PaymentFailed events.',
            ],
            // --- Pending extraction (still in monolith) ---
            [
                'module_slug'          => 'catalog',
                'module_name'          => 'Catalog',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-02',
                'owns_tables'          => ['products', 'categories', 'product_attributes', 'product_variants', 'product_translations'],
                'reads_from'           => ['media_assets'],
                'writes_to'            => ['products', 'categories', 'product_attributes', 'product_variants'],
                'data_classification'  => 'business',
                'consistency_model'    => 'eventual',
                'notes'                => 'Still in monolith. Extraction blocked on Identity extraction completing first.',
            ],
            [
                'module_slug'          => 'order',
                'module_name'          => 'Order',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-03',
                'owns_tables'          => ['orders', 'order_details', 'carts', 'cart_items'],
                'reads_from'           => ['products', 'wallets', 'payment_intents'],
                'writes_to'            => ['orders', 'order_details', 'carts', 'notification_logs', 'audit_logs'],
                'data_classification'  => 'business',
                'consistency_model'    => 'strong',
                'notes'                => 'Order placement is a distributed transaction — saga coordinates Catalog, Payment, Wallet, and Notification.',
            ],
            [
                'module_slug'          => 'payment',
                'module_name'          => 'Payment',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-04',
                'owns_tables'          => ['transactions', 'payment_intents', 'refunds'],
                'reads_from'           => ['wallets', 'orders'],
                'writes_to'            => ['transactions', 'payment_intents', 'refunds', 'wallet_transactions'],
                'data_classification'  => 'financial',
                'consistency_model'    => 'strong',
                'notes'                => 'PCI-DSS scope boundary — no raw card data stored. Gateway tokenisation via Gateways Module.',
            ],
            [
                'module_slug'          => 'wallet',
                'module_name'          => 'Wallet',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-05',
                'owns_tables'          => ['wallets', 'wallet_transactions', 'withdrawal_requests'],
                'reads_from'           => ['users', 'transactions'],
                'writes_to'            => ['wallets', 'wallet_transactions', 'withdrawal_requests'],
                'data_classification'  => 'financial',
                'consistency_model'    => 'strong',
                'notes'                => 'Ledger entries are immutable append-only. Balance derived from ledger aggregate — never stored as a mutable column.',
            ],
            [
                'module_slug'          => 'notification',
                'module_name'          => 'Notification',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-06',
                'owns_tables'          => ['notification_logs', 'notification_templates', 'user_notification_preferences'],
                'reads_from'           => ['users'],
                'writes_to'            => ['notification_logs'],
                'data_classification'  => 'operational',
                'consistency_model'    => 'eventual',
                'notes'                => 'Pub/sub consumer — subscribes to domain events from Order, RideShare, and Reels. At-least-once delivery with client-side dedup.',
            ],
            [
                'module_slug'          => 'file-media',
                'module_name'          => 'File/Media',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-13',
                'owns_tables'          => ['media_assets', 'storage_quotas', 'transcode_jobs'],
                'reads_from'           => [],
                'writes_to'            => ['media_assets', 'storage_quotas', 'transcode_jobs'],
                'data_classification'  => 'content',
                'consistency_model'    => 'eventual',
                'notes'                => 'Single write point for all binary assets. Other contexts receive CDN URLs only — never write to S3 directly.',
            ],
            [
                'module_slug'          => 'identity',
                'module_name'          => 'Identity & Access',
                'extraction_status'    => 'pending',
                'bounded_context_id'   => 'BC-01',
                'owns_tables'          => ['users', 'oauth_access_tokens', 'oauth_clients', 'password_resets', 'sessions'],
                'reads_from'           => [],
                'writes_to'            => ['users', 'oauth_access_tokens', 'password_resets', 'sessions', 'audit_logs'],
                'data_classification'  => 'pii',
                'consistency_model'    => 'strong',
                'notes'                => 'Extraction to Keycloak 24+ multi-realm. Legacy Passport/Session tokens bridged via ACL adapter during dual-validation period (F3).',
            ],
        ];
    }
}
