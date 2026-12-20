<?php

/**
 * SirusPlugin - Plugin bootstrap and hook registration for the Sirus Context Engine.
 *
 * @package Starisian\Sparxstar\Sirus
 */

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus;

if (! defined('ABSPATH')) {
    exit;
}

use Starisian\Sparxstar\Sirus\core\ContextEngine;
use Starisian\Sparxstar\Sirus\core\SirusDatabase;
use Starisian\Sparxstar\Sirus\core\PulseGenerator;
use Starisian\Sparxstar\Sirus\core\ClientTelemetry;
use Starisian\Sparxstar\Sirus\core\DeviceContinuity;
use Starisian\Sparxstar\Sirus\core\DeviceRepository;
use Starisian\Sparxstar\Sirus\core\IdentityResolver;
use Starisian\Sparxstar\Sirus\helpers\SirusRateLimit;
use Starisian\Sparxstar\Sirus\api\SirusRESTController;
use Starisian\Sparxstar\Sirus\admin\SirusDashboardPage;
use Starisian\Sparxstar\Sirus\api\SirusEventController;
use Starisian\Sparxstar\Sirus\core\NetworkContextBroker;
use Starisian\Sparxstar\Sirus\core\SirusEventAggregator;
use Starisian\Sparxstar\Sirus\core\SirusEventRepository;
use Starisian\Sparxstar\Sirus\helpers\SirusImpactScorer;
use Starisian\Sparxstar\Sirus\integrations\HeliosClient;
use Starisian\Sparxstar\Sirus\services\SirusDeviceParser;
use Starisian\Sparxstar\Sirus\core\SirusRuleHitRepository;
use Starisian\Sparxstar\Sirus\helpers\SirusPriorityScorer;
use Starisian\Sparxstar\Sirus\api\SirusDirectiveController;
use Starisian\Sparxstar\Sirus\helpers\SirusSignalEvaluator;
use Starisian\Sparxstar\Sirus\admin\SirusNetworkSettingsPage;
use Starisian\Sparxstar\Sirus\helpers\SirusMitigationRuleEngine;
use Starisian\Sparxstar\Sirus\services\SirusMitigationCoordinator;
use Starisian\Sparxstar\Sirus\core\SirusMitigationActionRepository;

/**
 * Singleton orchestrator for the Sirus Context Engine plugin.
 * Registers all WordPress hooks and bootstraps the service layer.
 */
final class SirusPlugin
{
    /** @var SirusPlugin|null */
    private static ?SirusPlugin $instance = null;

    /**
     * Returns the single SirusPlugin instance, creating it if necessary.
     */
    public static function getInstance(): SirusPlugin
    {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    /**
     * Private constructor – use getInstance().
     */
    private function __construct()
    {
        $this->registerHooks();
    }

    private bool $skipContextAssets = false;

    /** Legacy pages can render without context. Governed requests still fail closed. */
    public function prepareFrontendContext(): void
    {
        global $wp;
        $path = trim((string) ($wp->request ?? ''), '/');
        if (! preg_match('~^(sparxstar|aiwa)(/|$)~i', $path)) {
            $active = session_status() === PHP_SESSION_ACTIVE;
            if (\Starisian\SparxstarUEC\includes\SparxstarUECSessionManager::get_session_id() === '') {
                $this->skipContextAssets = true;
                error_log('[Sirus] Session unavailable. Skipping legacy page context.');
                return;
            }
            if (! $active) {
                session_write_close();
            }
        }
        ContextEngine::current();
    }

    /**
     * Registers WordPress hooks used by this plugin.
     */
    private function registerHooks(): void
    {
        add_action('rest_api_init', [ $this, 'registerRestRoutes' ]);
        // Establish the front-end session before the theme sends output.
        add_action('template_redirect', [ $this, 'prepareFrontendContext' ]);
        add_action('wp_enqueue_scripts', [ $this, 'enqueueAssets' ]);
        $this->initAdminPages();

        // Daily telemetry pruning cron.
        add_action(ClientTelemetry::CRON_HOOK, [ $this, 'runTelemetryPrune' ]);

        // 5-minute event aggregation cron.
        add_action(SirusEventAggregator::CRON_HOOK, [ $this, 'runEventAggregation' ]);
        add_filter('cron_schedules', [ $this, 'addCronSchedules' ]);

        // Must-use plugins never fire register_activation_hook(), so schema
        // creation and cron scheduling are performed on an early boot hook
        // instead. See SirusDatabase::maybe_upgrade_schema() for why this is
        // safe to run on every request.
        add_action('init', [ $this, 'bootSchemaAndCron' ], 1);
    }

    /**
     * Boot-time replacement for the activation hook this must-use plugin
     * never receives: brings the database schema up to date and ensures the
     * recurring crons are scheduled. Safe to call on every request.
     */
    public function bootSchemaAndCron(): void
    {
        global $wpdb;

        $db = new SirusDatabase($wpdb);
        $db->maybe_upgrade_schema();

        ClientTelemetry::schedule_cron();
        SirusEventAggregator::schedule_cron();
    }

    /**
     * Initialises admin and network-admin pages.
     *
     * Called directly from registerHooks(), which itself already runs on
     * plugins_loaded. It previously re-registered itself on plugins_loaded at
     * the same priority that was already executing; that only worked because
     * WP_Hook re-sorts its callback list mid-iteration, which is an
     * implementation detail rather than a documented guarantee.
     *
     * Construction is gated by is_admin() so admin page classes and their
     * repository dependencies are only instantiated during admin HTTP requests
     * (including network admin). Frontend, WP-Cron, and WP-CLI requests are
     * excluded.
     *
     * plugins_loaded fires before init, admin_menu, and network_admin_menu, so
     * constructor-registered hook callbacks are captured correctly. If any
     * downstream logic specifically requires init, it should use
     * add_action('init', ...) inside the relevant class.
     */
    public function initAdminPages(): void
    {
        if (! is_admin()) {
            return;
        }

        global $wpdb;

        // Network settings page: super-admin only, registered in network_admin_menu.
        new SirusNetworkSettingsPage();

        // Dashboard dependencies. The mitigation coordinator is not built
        // here: it is only needed by the REST controllers, which construct
        // their own on rest_api_init.
        $event_repo    = new SirusEventRepository($wpdb);
        $rule_hit_repo = new SirusRuleHitRepository($wpdb);

        new SirusDashboardPage($event_repo, new SirusPriorityScorer(), $rule_hit_repo);
    }

    /**
     * Instantiates and registers the Sirus REST routes.
     */
    public function registerRestRoutes(): void
    {
        global $wpdb;
        $device_repo       = new DeviceRepository($wpdb);
        $device_continuity = new DeviceContinuity($device_repo);
        $controller        = new SirusRESTController(
            $device_continuity,
            new PulseGenerator(),
            new IdentityResolver(new HeliosClient()),
            new ClientTelemetry($wpdb),
            new SirusDeviceParser(),
            new NetworkContextBroker()
        );
        $controller->register_routes();

        $event_repo    = new SirusEventRepository($wpdb);
        $rule_hit_repo = new SirusRuleHitRepository($wpdb);
        $action_repo   = new SirusMitigationActionRepository($wpdb);
        $coordinator   = new SirusMitigationCoordinator(
            new SirusSignalEvaluator(),
            new SirusImpactScorer(),
            new SirusMitigationRuleEngine(),
            $rule_hit_repo,
            $action_repo
        );

        $event_controller = new SirusEventController($event_repo, $coordinator, new SirusRateLimit());
        $event_controller->register_routes();

        $directive_controller = new SirusDirectiveController($coordinator, $rule_hit_repo);
        $directive_controller->register_routes();
    }

    /**
     * Enqueues front-end assets and injects the current context token.
     * The script file is only enqueued when the asset exists on disk.
     */
    public function enqueueAssets(): void
    {
        if (is_admin() || $this->skipContextAssets) {
            return;
        }

        $asset_path = SIRUS_PLUGIN_PATH . 'assets/js/sirus-context.js';
        if (! file_exists($asset_path)) {
            if (defined('WP_DEBUG') && WP_DEBUG) {
                wp_trigger_error(
                    __CLASS__ . '::enqueueAssets',
                    '[Sirus] Front-end asset not found, skipping enqueue: ' . $asset_path
                );
            }
            return;
        }

        $context = ContextEngine::current();
        $broker  = new NetworkContextBroker();
        $token   = $broker->issueToken($context, wp_salt('auth'));

        wp_enqueue_script(
            'sparxstar-sirus-context',
            plugins_url('assets/js/sirus-context.js', SIRUS_PLUGIN_FILE),
            [],
            SIRUS_VERSION,
            true
        );

        wp_localize_script(
            'sparxstar-sirus-context',
            'SirusContext',
            [
                'context_token' => $token,
                'device_id'     => $context->device_id,
                'session_id'    => $context->session_id,
                'site_id'       => $context->site_id,
                'rest_url'      => esc_url_raw(rest_url()),
                'nonce'         => wp_create_nonce('wp_rest'),
            ]
        );

        // Enqueue the Sirus observability bootstrap (error capture + session tracking).
        $bootstrap_path = SIRUS_PLUGIN_PATH . 'assets/js/sirus-bootstrap.js';
        if (file_exists($bootstrap_path)) {
            wp_enqueue_script(
                'sparxstar-sirus-bootstrap',
                plugins_url('assets/js/sirus-bootstrap.js', SIRUS_PLUGIN_FILE),
                [ 'sparxstar-sirus-context' ],
                SIRUS_VERSION,
                true
            );
        }
    }

    /**
     * Runs the daily telemetry pruning job.
     * Removes:
     *   - raw client error reports older than 60 days (sparxstar_client_reports)
     *   - sirus_events older than the retention window (default 30 days)
     */
    public function runTelemetryPrune(): void
    {
        global $wpdb;
        $telemetry = new ClientTelemetry($wpdb);
        $telemetry->prune();

        $event_repo = new SirusEventRepository($wpdb);
        $event_repo->prune();

        $rule_hit_repo = new SirusRuleHitRepository($wpdb);
        $rule_hit_repo->pruneOldHits(30);

        $action_repo = new SirusMitigationActionRepository($wpdb);
        $action_repo->pruneExpiredActions(30);

        $aggregator = new SirusEventAggregator($wpdb);
        $aggregator->prune(7); // Keep 7 days of aggregates.
    }

    /**
     * Adds the custom 'every_5_minutes' cron schedule.
     *
     * @param array<string, array<string, mixed>> $schedules Existing cron schedules.
     * @return array<string, array<string, mixed>>
     */
    public function addCronSchedules(array $schedules): array
    {
        if (! isset($schedules['every_5_minutes'])) {
            $schedules['every_5_minutes'] = [
                'interval' => SirusEventAggregator::CRON_INTERVAL_SEC,
                'display'  => esc_html__('Every 5 Minutes', 'sparxstar-sirus'),
            ];
        }
        return $schedules;
    }

    /**
     * Runs the 5-minute event aggregation compilation job.
     */
    public function runEventAggregation(): void
    {
        global $wpdb;
        $aggregator = new SirusEventAggregator($wpdb);
        $aggregator->compile();
    }

}
