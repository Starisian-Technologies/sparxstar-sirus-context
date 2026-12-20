<?php
/**
 * PHPUnit bootstrap for unit tests without a full WordPress stack.
 *
 * This loader wires up Composer's autoloader, defines the plugin constants
 * that production code expects, and registers lightweight shims for the small
 * subset of WordPress functions referenced by the isolated unit tests.
 *
 * @package Starisian\SparxstarUEC\Tests
 */

declare(strict_types=1);
require_once __DIR__ . '/integration/response-headers.php';

$autoload = dirname(__DIR__) . '/vendor/autoload.php';
if (file_exists($autoload)) {
    require $autoload;
}

// Always register a PSR-4 loader for the test namespace (and src if vendor is absent)
// so SirusTestCase and all test classes are found regardless of composer state.
spl_autoload_register(
    /**
     * Minimal PSR-4 loader for both UEC and Sirus namespaces.
     *
     * @param string $class Fully-qualified class name.
     * @return void
     */
    static function (string $class): void {
        $prefixes = [
            'Starisian\\Sparxstar\\Sirus\\Tests\\Unit\\' => dirname(__DIR__) . '/tests/unit/',
            'Starisian\\SparxstarUEC\\'                  => dirname(__DIR__) . '/src/',
            'Starisian\\Sparxstar\\Sirus\\'              => dirname(__DIR__) . '/src/',
        ];
        foreach ($prefixes as $prefix => $base) {
            if (str_starts_with($class, $prefix) === false) {
                continue;
            }
            $relative = substr($class, strlen($prefix));
            $path     = $base . str_replace('\\', '/', $relative) . '.php';
            if (file_exists($path)) {
                require $path;
                return;
            }
        }
    }
);

if (!defined('ABSPATH')) {
    define('ABSPATH', __DIR__ . '/../');
}

if (!defined('DAY_IN_SECONDS')) {
    define('DAY_IN_SECONDS', 86400);
}

if (!defined('ARRAY_A')) {
    define('ARRAY_A', 'ARRAY_A');
}

if (!defined('ARRAY_N')) {
    define('ARRAY_N', 'ARRAY_N');
}

if (!defined('OBJECT')) {
    define('OBJECT', 'OBJECT');
}

if (!function_exists('is_ssl')) {
    function is_ssl(): bool
    {
        return isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on';
    }
}

if (!defined('SPX_ENV_CHECK_PLUGIN_FILE')) {
    define('SPX_ENV_CHECK_PLUGIN_FILE', dirname(__DIR__) . '/sparxstar-user-environment-check.php');
}

if (!defined('SPX_ENV_CHECK_PLUGIN_PATH')) {
    define('SPX_ENV_CHECK_PLUGIN_PATH', dirname(__DIR__) . '/');
}

if (!defined('SPX_ENV_CHECK_VERSION')) {
    define('SPX_ENV_CHECK_VERSION', 'test');
}

if (!defined('SPX_ENV_CHECK_TEXT_DOMAIN')) {
    define('SPX_ENV_CHECK_TEXT_DOMAIN', 'sparxstar-user-environment-check');
}

if (!defined('SPX_ENV_CHECK_DB_TABLE_NAME')) {
    define('SPX_ENV_CHECK_DB_TABLE_NAME', 'sparxstar_uec_snapshots');
}

// Sirus Context Engine constants.
if (!defined('SIRUS_VERSION')) {
    define('SIRUS_VERSION', '1.0.0');
}
if (!defined('SIRUS_PLUGIN_FILE')) {
    define('SIRUS_PLUGIN_FILE', dirname(__DIR__) . '/sparxstar-sirus-context.php');
}
if (!defined('SIRUS_PLUGIN_PATH')) {
    define('SIRUS_PLUGIN_PATH', dirname(__DIR__) . '/');
}
if (!defined('SIRUS_PLUGIN_SLUG')) {
    define('SIRUS_PLUGIN_SLUG', 'sparxstar-sirus-context');
}

/**
 * In-memory option store keyed by blog ID.
 *
 * @var array<int, array<string, mixed>>
 */
$GLOBALS['wp_options'] = $GLOBALS['wp_options'] ?? [];

/**
 * In-memory cache store used by the WordPress cache shims.
 *
 * @var array<string, array<string, mixed>>
 */
$GLOBALS['wp_cache_store'] = $GLOBALS['wp_cache_store'] ?? [];

/**
 * Registry used by the action shim to capture hooks.
 *
 * @var array<string, array<int, array<string, mixed>>>
 */
$GLOBALS['registered_actions'] = $GLOBALS['registered_actions'] ?? [];

/**
 * Registry of scheduled hooks captured by cron shims.
 *
 * @var array<string, array<int, array<string, mixed>>>
 */
$GLOBALS['scheduled_hooks'] = $GLOBALS['scheduled_hooks'] ?? [];

/**
 * Collection of SQL statements passed to dbDelta for assertions.
 *
 * @var array<int, string>
 */
$GLOBALS['dbDelta_queries'] = $GLOBALS['dbDelta_queries'] ?? [];

/**
 * Track blog IDs switched to during multisite tests.
 *
 * @var array<int, int>
 */
$GLOBALS['switched_blogs'] = $GLOBALS['switched_blogs'] ?? [];

/**
 * Track the current blog context for multisite stubs.
 *
 * @var int
 */
$GLOBALS['current_blog_id'] = $GLOBALS['current_blog_id'] ?? 1;

/**
 * Registry used by the register_rest_route shim to capture routes for assertions.
 *
 * @var array<int, array<string, mixed>>
 */
$GLOBALS['spx_registered_routes'] = $GLOBALS['spx_registered_routes'] ?? [];

if (!function_exists('plugin_dir_path')) {
    /**
     * Shimmed version of plugin_dir_path for the unit test environment.
     *
     * @param string $file Absolute path to a file inside the plugin.
     * @return string Normalised directory path ending with a slash.
     */
    function plugin_dir_path(string $file): string
    {
        return rtrim(dirname($file), DIRECTORY_SEPARATOR) . DIRECTORY_SEPARATOR;
    }
}

if (!function_exists('apply_filters')) {
    /**
     * Basic filter shim that applies registered callbacks in priority order.
     *
     * When no callbacks are registered, the provided value is returned unchanged.
     *
     * @param string $hook_name Hook name.
     * @param mixed  $value     Value to filter.
     * @param mixed  ...$args   Additional hook arguments.
     * @return mixed Filtered value.
     */
    function apply_filters(string $hook_name, mixed $value, mixed ...$args): mixed
    {
        $filters = $GLOBALS['registered_filters'][$hook_name] ?? [];

        if ($filters === []) {
            return $value;
        }

        usort(
            $filters,
            static fn (array $left, array $right): int => (int) $left['priority'] <=> (int) $right['priority']
        );

        $filtered = $value;

        foreach ($filters as $filter) {
            $accepted_args  = max(1, (int) ($filter['args'] ?? 1));
            $callback_args  = array_merge([ $filtered ], array_slice($args, 0, $accepted_args - 1));
            $filtered = $filter['callback'](...$callback_args);
        }

        return $filtered;
    }
}

if (!function_exists('plugin_basename')) {
    /**
     * Shimmed version of plugin_basename mirroring WordPress behaviour.
     *
     * @param string $file Absolute path to the plugin file.
     * @return string Plugin basename composed of directory and file name.
     */
    function plugin_basename(string $file): string
    {
        return ltrim(str_replace(dirname($file) . DIRECTORY_SEPARATOR, '', $file), DIRECTORY_SEPARATOR);
    }
}

if (!function_exists('load_plugin_textdomain')) {
    /**
     * Stubbed translation loader that simply records the request.
     *
     * @param string      $domain Text domain to load.
     * @param bool        $deprecated Unused legacy parameter.
     * @param string|bool $plugin_rel_path Optional relative path.
     * @return bool       Always true in the test environment.
     */
    function load_plugin_textdomain(string $domain, bool $deprecated = false, $plugin_rel_path = false): bool
    {
        $GLOBALS['loaded_textdomains'][] = [$domain, $plugin_rel_path];
        return true;
    }
}

if (!function_exists('is_admin')) {
    /**
     * Indicates whether the current request targets the WordPress admin area.
     * Always returns false in unit tests so that admin hooks are skipped.
     *
     * @return bool False to keep the environment minimal.
     */
    function is_admin(): bool
    {
        return false;
    }
}

if (!function_exists('is_super_admin')) {
    /**
     * Stubbed super admin check used for multisite lifecycle handlers.
     *
     * Returns true by default. Individual tests can override per user ID
     * by setting $GLOBALS['__is_super_admin_map'][$user_id] = false.
     *
     * @param int|null $user_id Optional user ID to check.
     * @return bool True by default to allow network operations in tests.
     */
    function is_super_admin(?int $user_id = null): bool
    {
        if ($user_id !== null && isset($GLOBALS['__is_super_admin_map'][$user_id])) {
            return (bool) $GLOBALS['__is_super_admin_map'][$user_id];
        }
        return true;
    }
}

if (!function_exists('is_multisite')) {
    /**
     * Indicates whether the multisite flag is set for the test run.
     *
     * @return bool Controlled via the global __is_multisite flag.
     */
    function is_multisite(): bool
    {
        return (bool) ($GLOBALS['__is_multisite'] ?? false);
    }
}

if (!function_exists('get_sites')) {
    /**
     * Return the synthetic site list used in multisite tests.
     *
     * @param array<string, mixed> $args Optional query arguments.
     * @return array<int, object> Sites with blog_id properties.
     */
    function get_sites(array $args = []): array
    {
        $sites  = $GLOBALS['__sites'] ?? [];
        $offset = max(0, (int) ($args['offset'] ?? 0));
        $number = isset($args['number']) ? max(0, (int) $args['number']) : 0;

        if ($number === 0) {
            return array_slice($sites, $offset);
        }

        return array_slice($sites, $offset, $number);
    }
}

if (!function_exists('switch_to_blog')) {
    /**
     * Switch the global blog context for multisite simulations.
     *
     * @param int $blog_id Target site ID.
     * @return void
     */
    function switch_to_blog(int $blog_id): void
    {
        $GLOBALS['switched_blogs'][] = $blog_id;
        $GLOBALS['current_blog_id'] = $blog_id;
        $GLOBALS['wpdb']->prefix = $blog_id === 1 ? $GLOBALS['wpdb']->base_prefix : $GLOBALS['wpdb']->base_prefix . $blog_id . '_';
    }
}

if (!function_exists('restore_current_blog')) {
    /**
     * Restore the blog context back to the primary site.
     *
     * @return void
     */
    function restore_current_blog(): void
    {
        $GLOBALS['current_blog_id'] = 1;
        $GLOBALS['wpdb']->prefix    = $GLOBALS['wpdb']->base_prefix;
    }
}

if (!class_exists('WP_Site')) {
    /**
     * Minimal stand-in for WordPress' WP_Site object.
     */
    class WP_Site
    {
        /**
         * Unique identifier for the site.
         *
         * @var int
         */
        public int $blog_id;

        /**
         * @param array<string, int> $properties Site properties.
         */
        public function __construct(array $properties)
        {
            $this->blog_id = (int) ($properties['blog_id'] ?? 0);
        }
    }
}

if (!function_exists('esc_html')) {
    /**
     * Basic HTML-escaping helper mirroring WordPress' esc_html.
     *
     * @param string $text Text to escape.
     * @return string Escaped text safe for output.
     */
    function esc_html(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_html__')) {
    /**
     * Translation helper that proxies to the esc_html shim for tests.
     *
     * @param string $text   Text to translate.
     * @param string $domain Optional text domain.
     * @return string        Escaped translation string.
     */
    function esc_html__(string $text, string $domain = ''): string
    {
        unset($domain);
        return esc_html($text);
    }
}

if (!function_exists('esc_html_e')) {
    /**
     * Echoing translation helper mirroring WordPress' esc_html_e.
     *
     * @param string $text   Text to echo.
     * @param string $domain Optional text domain.
     * @return void
     */
    function esc_html_e(string $text, string $domain = ''): void
    {
        echo esc_html__($text, $domain);
    }
}

if (!function_exists('current_user_can')) {
    /**
     * Capability check shim for uninstall guard logic.
     *
     * @param string $capability Requested capability.
     * @return bool True by default for deterministic tests.
     */
    function current_user_can(string $capability): bool
    {
        if (isset($GLOBALS['__current_user_can'][$capability])) {
            return (bool) $GLOBALS['__current_user_can'][$capability];
        }

        return true;
    }
}

if (!function_exists('user_can')) {
    /**
     * Capability check shim keyed by user ID and capability.
     *
     * @param int    $user_id    User identifier.
     * @param string $capability Requested capability.
     * @return bool Whether the capability is granted.
     */
    function user_can(int $user_id, string $capability): bool
    {
        if (isset($GLOBALS['__user_can_map'][$user_id][$capability])) {
            return (bool) $GLOBALS['__user_can_map'][$user_id][$capability];
        }

        if (($GLOBALS['__current_user_id'] ?? 0) === $user_id) {
            return current_user_can($capability);
        }

        return false;
    }
}

if (!function_exists('sanitize_text_field')) {
    /**
     * Minimal sanitiser matching the WordPress helper used by production code.
     *
     * @param string $value Raw input value.
     * @return string Trimmed and stripped version suitable for tests.
     */
    function sanitize_text_field(string $value): string
    {
        return trim(strip_tags($value));
    }
}

if (!function_exists('wp_json_encode')) {
    /**
     * JSON encoder shim mirroring WordPress' helper.
     *
     * @param mixed $data Data to encode.
     * @return string JSON representation.
     */
    function wp_json_encode(mixed $data): string
    {
        return json_encode($data, JSON_THROW_ON_ERROR);
    }
}

if (!function_exists('get_current_user_id')) {
    /**
     * Shim for get_current_user_id returning zero in the isolated environment.
     *
     * @return int Simulated user identifier.
     */
    function get_current_user_id(): int
    {
        return (int) ($GLOBALS['__current_user_id'] ?? 0);
    }
}

if (!function_exists('wp_cache_get')) {
    /**
     * Minimal stand-in for wp_cache_get using the in-memory store.
     *
     * @param string $key   Cache key to retrieve.
     * @param string $group Cache group namespace.
     * @return mixed        Stored value or false when no cache entry exists.
     */
    function wp_cache_get(string $key, string $group = ''): mixed
    {
        return $GLOBALS['wp_cache_store'][$group][$key] ?? false;
    }
}

if (!function_exists('wp_cache_flush')) {
    /**
     * Flush the entire cache store for the current test run.
     *
     * @return bool True on completion.
     */
    function wp_cache_flush(): bool
    {
        $GLOBALS['wp_cache_store'] = [];
        return true;
    }
}

if (!function_exists('wp_cache_set')) {
    /**
     * Minimal stand-in for wp_cache_set using the in-memory store.
     *
     * @param string $key     Cache key to store.
     * @param mixed  $value   Arbitrary value to persist.
     * @param string $group   Cache group namespace.
     * @param int    $timeout Ignored timeout parameter kept for signature parity.
     * @return bool           Whether the value was stored.
     */
    function wp_cache_set(string $key, mixed $value, string $group = '', int $timeout = 0): bool
    {
        if (!isset($GLOBALS['wp_cache_store'][$group])) {
            $GLOBALS['wp_cache_store'][$group] = [];
        }

        $GLOBALS['wp_cache_store'][$group][$key] = $value;
        return true;
    }
}

if (!function_exists('wp_cache_delete')) {
    /**
     * Minimal stand-in for wp_cache_delete using the in-memory store.
     *
     * @param string $key   Cache key to delete.
     * @param string $group Cache group namespace.
     * @return bool         Whether the key existed prior to deletion.
     */
    function wp_cache_delete(string $key, string $group = ''): bool
    {
        if (!isset($GLOBALS['wp_cache_store'][$group][$key])) {
            return false;
        }

        unset($GLOBALS['wp_cache_store'][$group][$key]);
        return true;
    }
}

if (!function_exists('add_action')) {
    /**
     * Test shim for add_action that records callbacks without executing them.
     *
     * @param string   $hook     Name of the hook being registered.
     * @param callable $callback Callback to run when the hook fires.
     * @param int      $priority Execution priority.
     * @param int      $args     Number of accepted arguments.
     * @return bool              Always true for testing.
     */
    function add_action(string $hook, callable $callback, int $priority = 10, int $args = 1): bool
    {
        $GLOBALS['registered_actions'][$hook][] = [
            'callback' => $callback,
            'priority' => $priority,
            'args' => $args,
        ];
        return true;
    }
}

if (!function_exists('register_activation_hook')) {
    /**
     * Shim for register_activation_hook retained for parity with the plugin bootstrap.
     *
     * @param string   $file     Main plugin file path.
     * @param callable $callback Activation callback.
     * @return void
     */
    function register_activation_hook(string $file, callable $callback): void
    {
        $GLOBALS['registered_activation_hook'] = ['file' => $file, 'callback' => $callback];
    }
}

if (!function_exists('register_deactivation_hook')) {
    /**
     * Shim for register_deactivation_hook retained for parity with the plugin bootstrap.
     *
     * @param string   $file     Main plugin file path.
     * @param callable $callback Deactivation callback.
     * @return void
     */
    function register_deactivation_hook(string $file, callable $callback): void
    {
        $GLOBALS['registered_deactivation_hook'] = ['file' => $file, 'callback' => $callback];
    }
}

if (!function_exists('register_uninstall_hook')) {
    /**
     * Shim for register_uninstall_hook retained for parity with the plugin bootstrap.
     *
     * @param string   $file     Main plugin file path.
     * @param callable $callback Uninstall callback.
     * @return void
     */
    function register_uninstall_hook(string $file, callable $callback): void
    {
        $GLOBALS['registered_uninstall_hook'] = ['file' => $file, 'callback' => $callback];
    }
}

if (!class_exists('wpdb')) {
    /**
     * Lightweight stand-in for WordPress' wpdb class.
     */
    class wpdb
    {
        /**
         * Simulated base prefix used when composing table names.
         *
         * @var string
         */
        public string $base_prefix = 'wp_';

        /**
         * Active prefix reflecting the current blog context.
         *
         * @var string
         */
        public string $prefix = 'wp_';

        /**
         * Logged queries executed via the insert helper.
         *
         * @var array<int, array{table: string, data: array<string, mixed>}>
         */
        public array $queries = [];

        /**
         * Placeholder for the most recent insert identifier.
         *
         * @var int
         */
        public int $insert_id = 0;

        /**
         * Mimic WordPress' insert helper by capturing the provided arguments.
         *
         * @param string               $table Table name being written to.
         * @param array<string, mixed> $data  Data payload to store.
         * @return bool                        True on success.
         */
        public function insert(string $table, array $data, array $format = []): bool
        {
            $this->queries[] = ['table' => $table, 'data' => $data, 'format' => $format];
            $this->insert_id++;
            return true;
        }

        /**
         * Mimic WordPress' update helper by capturing the provided arguments.
         *
         * @param string               $table Table name.
         * @param array<string, mixed> $data  Data payload to update.
         * @param array<string, mixed> $where Where clause.
         * @return bool                        True on success.
         */
        public function update(
            string $table,
            array $data,
            array $where,
            array $format = [],
            array $where_format = []
        ): bool {
            $this->queries[] = [
                'table'        => $table,
                'data'         => $data,
                'where'        => $where,
                'format'       => $format,
                'where_format' => $where_format,
            ];
            return true;
        }

        /**
         * Mimic WordPress' query helper by recording the SQL string.
         * Returns 0 on success (rows affected), matching wpdb's int|false contract.
         * Note: always returns 0 in tests regardless of actual rows matched — this
         * is sufficient for asserting that queries are correctly constructed and
         * dispatched; row-count assertions should use integration tests.
         *
         * @param string $query SQL string.
         * @return int|false 0 on success (rows affected); false to simulate DB error.
         */
        public function query(string $query): int|false
        {
            $this->queries[] = ['query' => $query];
            return 0;
        }

        /**
         * Return a consistent charset collate string.
         *
         * @return string Charset statement.
         */
        public function get_charset_collate(): string
        {
            return 'DEFAULT CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci';
        }

        /**
         * Basic prepare helper replacing placeholders with provided values.
         *
         * @param string $query SQL with placeholders.
         * @param mixed  ...$args Values to interpolate.
         * @return string Prepared SQL.
         */
        public function prepare(string $query, ...$args): string
        {
            foreach ($args as $arg) {
                $safe = is_int($arg) ? (string) $arg : "'" . addslashes((string) $arg) . "'";
                $query = preg_replace('/%[sd]/', $safe, $query, 1) ?? $query;
            }
            return $query;
        }

        /**
         * Stubbed getter for a single scalar result.
         *
         * @param string $query SQL string.
         * @return mixed        Any scalar returned by the test fixture, or null for absent rows.
         */
        public function get_var(string $query): mixed
        {
            $this->queries[] = ['query' => $query];
            return $GLOBALS['wpdb_get_var'] ?? null;
        }

        /**
         * Stubbed getter for a row result.
         *
         * @param string $query SQL string.
         * @param string $output Output type constant (unused).
         * @return array<string, mixed>|object|null Null to indicate no results.
         */
        public function get_row(string $query, string $output = OBJECT): array|object|null
        {
            unset($output);
            $this->queries[] = ['query' => $query];
            return null;
        }

        /**
         * Stubbed getter for multiple rows.
         * Returns the value set in $GLOBALS['wpdb_get_results'] if present,
         * otherwise an empty array.
         *
         * @param string $query  SQL string.
         * @param string $output Output type constant (e.g. ARRAY_A).
         * @return array<int, array<string, mixed>>
         */
        public function get_results(string $query, string $output = ARRAY_A): array
        {
            $this->queries[] = ['query' => $query];
            return $GLOBALS['wpdb_get_results'] ?? [];
        }
    }
}

$GLOBALS['wpdb'] = $GLOBALS['wpdb'] ?? new wpdb();

if (!function_exists('wp_next_scheduled')) {
    /**
     * Inspect the scheduled hooks registry for the next matching occurrence.
     *
     * @param string $hook Hook name.
     * @param array  $args Arguments for the event.
     * @return int|null Timestamp when scheduled or null if missing.
     */
    function wp_next_scheduled(string $hook, array $args = []): ?int
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        $hash    = md5($blog_id . '|' . $hook . serialize($args));
        return $GLOBALS['scheduled_hooks'][$hash]['timestamp'] ?? null;
    }
}

if (!function_exists('wp_schedule_event')) {
    /**
     * Record a scheduled hook in the in-memory registry.
     *
     * @param int    $timestamp When to run.
     * @param string $recurrence Recurrence key.
     * @param string $hook Hook name.
     * @param array  $args Arguments to pass.
     * @return bool  True after recording.
     */
    function wp_schedule_event(int $timestamp, string $recurrence, string $hook, array $args = []): bool
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        $hash    = md5($blog_id . '|' . $hook . serialize($args));
        $GLOBALS['scheduled_hooks'][$hash] = [
            'blog_id' => $blog_id,
            'timestamp' => $timestamp,
            'recurrence' => $recurrence,
            'hook' => $hook,
            'args' => $args,
        ];
        return true;
    }

    if (!function_exists('wp_schedule_single_event')) {
        /**
         * Record a one-off scheduled hook in the in-memory registry.
         *
         * @param int    $timestamp When to run.
         * @param string $hook Hook name.
         * @param array  $args Arguments to pass.
         * @return bool  True after recording.
         */
        function wp_schedule_single_event(int $timestamp, string $hook, array $args = []): bool
        {
            $blog_id = $GLOBALS['current_blog_id'] ?? 1;
            $hash    = md5($blog_id . '|' . $hook . serialize($args));
            $GLOBALS['scheduled_hooks'][$hash] = [
                'blog_id' => $blog_id,
                'timestamp' => $timestamp,
                'recurrence' => false,
                'hook' => $hook,
                'args' => $args,
            ];
            return true;
        }
    }
}

if (!function_exists('wp_unschedule_event')) {
    /**
     * Remove a scheduled hook instance from the registry.
     *
     * @param int    $timestamp Timestamp for the event.
     * @param string $hook Hook name.
     * @param array  $args Arguments used when scheduling.
     * @return bool  True when removed.
     */
    function wp_unschedule_event(int $timestamp, string $hook, array $args = []): bool
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        $hash    = md5($blog_id . '|' . $hook . serialize($args));
        unset($GLOBALS['scheduled_hooks'][$hash]);
        unset($timestamp);
        return true;
    }
}

if (!function_exists('wp_clear_scheduled_hook')) {
    /**
     * Remove all scheduled occurrences of a hook.
     *
     * @param string $hook Hook name.
     * @return bool  True when cleared.
     */
    function wp_clear_scheduled_hook(string $hook): bool
    {
        foreach (array_keys($GLOBALS['scheduled_hooks']) as $hash) {
            if (isset($GLOBALS['scheduled_hooks'][$hash]['hook']) && $GLOBALS['scheduled_hooks'][$hash]['hook'] === $hook) {
                unset($GLOBALS['scheduled_hooks'][$hash]);
            }
        }
        return true;
    }
}

if (!function_exists('as_next_scheduled_action')) {
    /**
     * Stub for Action Scheduler check used by the scheduler helper.
     *
     * @param string $hook Hook name.
     * @param array  $args Arguments.
     * @return bool  False to force scheduling.
     */
    function as_next_scheduled_action(string $hook, array $args = []): bool
    {
        unset($hook, $args);
        return false;
    }
}

if (!function_exists('as_schedule_recurring_action')) {
    /**
     * Stub for Action Scheduler scheduling used by the scheduler helper.
     *
     * @param int    $timestamp When to run.
     * @param int    $interval Interval in seconds.
     * @param string $hook Hook name.
     * @param array  $args Arguments.
     * @return bool  True after recording.
     */
    function as_schedule_recurring_action(int $timestamp, int $interval, string $hook, array $args = []): bool
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        $hash    = md5($blog_id . '|' . $hook . serialize($args));
        $GLOBALS['scheduled_hooks'][$hash] = [
            'blog_id' => $blog_id,
            'timestamp' => $timestamp,
            'interval' => $interval,
            'hook' => $hook,
            'args' => $args,
        ];
        return true;
    }
}

if (!function_exists('as_unschedule_all_actions')) {
    /**
     * Stub for clearing Action Scheduler events.
     *
     * @param string $hook Hook name.
     * @param array  $args Arguments.
     * @return void
     */
    function as_unschedule_all_actions(string $hook, array $args = []): void
    {
        foreach (array_keys($GLOBALS['scheduled_hooks']) as $hash) {
            if (isset($GLOBALS['scheduled_hooks'][$hash]['hook']) && $GLOBALS['scheduled_hooks'][$hash]['hook'] === $hook) {
                unset($GLOBALS['scheduled_hooks'][$hash]);
            }
        }
        unset($args);
    }
}

if (!function_exists('dbDelta')) {
    /**
     * Capture dbDelta SQL statements for assertions.
     *
     * @param string $sql SQL statement.
     * @return array<int, mixed> Empty array placeholder.
     */
    function dbDelta(string $sql): array
    {
        $GLOBALS['dbDelta_queries'][] = $sql;
        return [];
    }
}

if (!function_exists('get_option')) {
    /**
     * Retrieve an option value from the in-memory store.
     *
     * @param string $name Option name.
     * @param mixed  $default Default value.
     * @return mixed Stored value or default.
     */
    function get_option(string $name, mixed $default = false): mixed
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        return $GLOBALS['wp_options'][$blog_id][$name] ?? $default;
    }
}

if (!function_exists('add_option')) {
    /**
     * Add an option to the in-memory store if it does not exist.
     *
     * @param string $name Option name.
     * @param mixed  $value Option value.
     * @return bool True when added or already exists.
     */
    function add_option(string $name, mixed $value): bool
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        if (isset($GLOBALS['wp_options'][$blog_id][$name])) {
            return true;
        }
        $GLOBALS['wp_options'][$blog_id][$name] = $value;
        return true;
    }
}

if (!function_exists('update_option')) {
    /**
     * Update an option in the in-memory store.
     *
     * @param string $name Option name.
     * @param mixed  $value Option value.
     * @return bool True after storing.
     */
    function update_option(string $name, mixed $value): bool
    {
        $blog_id                              = $GLOBALS['current_blog_id'] ?? 1;
        $GLOBALS['wp_options'][$blog_id][$name] = $value;
        return true;
    }
}

if (!function_exists('delete_option')) {
    /**
     * Delete an option from the in-memory store.
     *
     * @param string $name Option name.
     * @return bool True when removed.
     */
    function delete_option(string $name): bool
    {
        $blog_id = $GLOBALS['current_blog_id'] ?? 1;
        unset($GLOBALS['wp_options'][$blog_id][$name]);
        return true;
    }
}

if (!function_exists('get_blog_option')) {
    /**
     * Get an option for a specific blog from the in-memory store.
     *
     * @param int    $blog_id Blog/site ID.
     * @param string $name    Option name.
     * @param mixed  $default Default value.
     * @return mixed
     */
    function get_blog_option(int $blog_id, string $name, mixed $default = false): mixed
    {
        return $GLOBALS['wp_options'][$blog_id][$name] ?? $default;
    }
}

if (!function_exists('update_blog_option')) {
    /**
     * Update an option for a specific blog in the in-memory store.
     *
     * @param int    $blog_id Blog/site ID.
     * @param string $name    Option name.
     * @param mixed  $value   Option value.
     * @return bool True after storing.
     */
    function update_blog_option(int $blog_id, string $name, mixed $value): bool
    {
        $GLOBALS['wp_options'][$blog_id][$name] = $value;
        return true;
    }
}

if (!function_exists('wp_rand')) {
    /**
     * Shim for WordPress' wp_rand helper using PHP's random_int.
     *
     * @param int $min Minimum value.
     * @param int $max Maximum value.
     * @return int Random integer.
     */
    function wp_rand(int $min = 0, int $max = 4294967295): int
    {
        return random_int($min, $max);
    }
}

if (!function_exists('wp_generate_uuid4')) {
    /**
     * Generate a pseudo-random UUIDv4 string for tests.
     *
     * @return string UUID.
     */
    function wp_generate_uuid4(): string
    {
        return sprintf(
            '%04x%04x-%04x-%04x-%04x-%04x%04x%04x',
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0x0fff) | 0x4000,
            random_int(0, 0x3fff) | 0x8000,
            random_int(0, 0xffff),
            random_int(0, 0xffff),
            random_int(0, 0xffff)
        );
    }
}

if (!function_exists('wp_is_uuid')) {
    /**
     * Validates whether a string is a valid UUID (any version).
     *
     * @param mixed  $uuid    The value to check.
     * @param int    $version Optional version number (4 accepted; any version checked).
     * @return bool True if the string is a valid UUID, false otherwise.
     */
    function wp_is_uuid(mixed $uuid, int $version = 0): bool
    {
        if (! is_string($uuid)) {
            return false;
        }
        if (4 === $version) {
            return (bool) preg_match(
                '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i',
                $uuid
            );
        }
        return (bool) preg_match(
            '/^[0-9a-f]{8}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{4}-[0-9a-f]{12}$/i',
            $uuid
        );
    }
}

if (!function_exists('register_rest_route')) {
    /**
     * Stub for register_rest_route that records registered routes for assertions.
     *
     * @param string $namespace REST namespace.
     * @param string $route     Route pattern.
     * @param array  $args      Route arguments.
     * @param bool   $override  Whether to override an existing route.
     * @return bool Always true.
     */
    function register_rest_route(string $namespace, string $route, array $args = [], bool $override = false): bool
    {
        unset($override);
        $GLOBALS['spx_registered_routes'] ??= [];
        $GLOBALS['spx_registered_routes'][] = [
            'namespace' => $namespace,
            'route'     => $route,
            'args'      => $args,
        ];
        return true;
    }
}

if (!function_exists('do_action')) {
    /**
     * Stub for WordPress' do_action that records fired hook names.
     *
     * @param string $hook_name Name of the action hook being fired.
     * @param mixed  ...$args   Optional arguments passed to the hook.
     * @return void
     */
    function do_action(string $hook_name, mixed ...$args): void
    {
        $GLOBALS['fired_actions'] ??= [];
        $GLOBALS['fired_actions'][$hook_name] ??= [];
        $GLOBALS['fired_actions'][$hook_name][] = $args;
    }
}

if (!function_exists('did_action')) {
    /**
     * Stub for WordPress' did_action that checks whether a hook has fired.
     *
     * @param string $hook_name Name of the action hook to check.
     * @return int Number of times the action has fired (0 if never).
     */
    function did_action(string $hook_name): int
    {
        return isset($GLOBALS['fired_actions'][$hook_name])
            ? count($GLOBALS['fired_actions'][$hook_name])
            : 0;
    }
}

if (!function_exists('wp_die')) {
    /**
     * Stub for WordPress' wp_die that records the call without halting execution.
     * Allows tests that load the plugin bootstrap to continue past error handling.
     *
     * @param string|array $message Error message or arguments.
     * @param string       $title   Optional page title.
     * @param string|array $args    Optional arguments.
     * @return void
     */
    function wp_die(string|array $message = '', string $title = '', string|array $args = []): void
    {
        $GLOBALS['wp_die_calls'][] = ['message' => $message, 'title' => $title, 'args' => $args];
    }
}

if (!function_exists('deactivate_plugins')) {
    /**
     * Stub for WordPress' deactivate_plugins that records the call.
     *
     * @param string|array $plugins Plugin file or array of plugin files.
     * @return void
     */
    function deactivate_plugins(string|array $plugins): void
    {
        $GLOBALS['deactivated_plugins'][] = $plugins;
    }
}

// Sirus-specific WordPress function shims.
if (!function_exists('get_bloginfo')) {
    /**
     * Stub for WordPress' get_bloginfo.
     *
     * @param string $show  The field to return.
     * @param string $filter Whether to apply filters.
     * @return string
     */
    function get_bloginfo(string $show = '', string $filter = 'raw'): string
    {
        return match ($show) {
            'url', 'home' => 'https://example.com',
            'name'        => 'Test Site',
            'charset'     => 'UTF-8',
            default       => '',
        };
    }
}

if (!function_exists('get_current_blog_id')) {
    /**
     * Stub for WordPress' get_current_blog_id.
     *
     * @return int
     */
    function get_current_blog_id(): int
    {
        return (int) ($GLOBALS['current_blog_id'] ?? 1);
    }
}

if (!function_exists('get_current_network_id')) {
    /**
     * Stub for WordPress' get_current_network_id.
     *
     * @return int
     */
    function get_current_network_id(): int
    {
        return 1;
    }
}

if (!function_exists('stripslashes_deep')) {
    /**
     * Stub for WordPress' stripslashes_deep.
     * Recursively strips slashes from strings in arrays/objects.
     *
     * @param mixed $value Value to strip slashes from.
     * @return mixed
     */
    function stripslashes_deep(mixed $value): mixed
    {
        if (is_array($value)) {
            return array_map('stripslashes_deep', $value);
        }
        if (is_object($value)) {
            foreach (get_object_vars($value) as $key => $val) {
                $value->$key = stripslashes_deep($val);
            }
            return $value;
        }
        return is_string($value) ? stripslashes($value) : $value;
    }
}

if (!function_exists('wp_unslash')) {
    /**
     * Stub for WordPress' wp_unslash.
     *
     * @param string|array $value Value to strip slashes from.
     * @return string|array
     */
    function wp_unslash(string|array $value): string|array
    {
        return is_array($value) ? stripslashes_deep($value) : stripslashes($value);
    }
}

if (!function_exists('esc_url_raw')) {
    /**
     * Stub for WordPress' esc_url_raw.
     *
     * @param string $url URL to sanitize.
     * @return string
     */
    function esc_url_raw(string $url): string
    {
        return filter_var($url, FILTER_SANITIZE_URL) ?: '';
    }
}

if (!function_exists('rest_url')) {
    /**
     * Stub for WordPress' rest_url.
     *
     * @param string $path Path.
     * @return string
     */
    function rest_url(string $path = ''): string
    {
        return 'https://example.com/wp-json/' . ltrim($path, '/');
    }
}

if (!function_exists('wp_create_nonce')) {
    /**
     * Stub for WordPress' wp_create_nonce.
     *
     * @param string $action Nonce action.
     * @return string
     */
    function wp_create_nonce(string $action = ''): string
    {
        return 'test_nonce_' . hash('sha256', $action);
    }
}

if (!function_exists('wp_enqueue_script')) {
    /**
     * Stub for WordPress' wp_enqueue_script.
     *
     * @param string $handle  Script handle.
     * @param string $src     Script URL.
     * @param array  $deps    Dependencies.
     * @param mixed  $ver     Version.
     * @param bool   $in_footer Whether to load in footer.
     * @return void
     */
    function wp_enqueue_script(string $handle, string $src = '', array $deps = [], mixed $ver = false, bool $in_footer = false): void
    {
        $GLOBALS['enqueued_scripts'][] = compact('handle', 'src', 'deps', 'ver', 'in_footer');
    }
}

if (!function_exists('wp_localize_script')) {
    /**
     * Stub for WordPress' wp_localize_script.
     *
     * @param string $handle Script handle.
     * @param string $object_name JS object name.
     * @param array  $l10n  Data to localize.
     * @return bool
     */
    function wp_localize_script(string $handle, string $object_name, array $l10n): bool
    {
        $GLOBALS['localized_scripts'][$handle][$object_name] = $l10n;
        return true;
    }
}

if (!function_exists('plugins_url')) {
    /**
     * Stub for WordPress' plugins_url.
     *
     * @param string $path   Path relative to plugin.
     * @param string $plugin Plugin file path.
     * @return string
     */
    function plugins_url(string $path = '', string $plugin = ''): string
    {
        return 'https://example.com/wp-content/plugins/' . ltrim($path, '/');
    }
}

if (!function_exists('get_transient')) {
    /**
     * Stub for WordPress' get_transient.
     *
     * @param string $transient Transient name.
     * @return mixed
     */
    function get_transient(string $transient): mixed
    {
        return $GLOBALS['transients'][$transient] ?? false;
    }
}

if (!function_exists('set_transient')) {
    /**
     * Stub for WordPress' set_transient.
     *
     * @param string $transient  Transient name.
     * @param mixed  $value      Transient value.
     * @param int    $expiration Expiration in seconds.
     * @return bool
     */
    function set_transient(string $transient, mixed $value, int $expiration = 0): bool
    {
        $GLOBALS['transients'][$transient] = $value;
        return true;
    }
}

if (!function_exists('delete_transient')) {
    /**
     * Stub for WordPress' delete_transient.
     *
     * @param string $transient Transient name.
     * @return bool
     */
    function delete_transient(string $transient): bool
    {
        unset($GLOBALS['transients'][$transient]);
        return true;
    }
}

if (!function_exists('is_wp_error')) {
    /**
     * Stub for WordPress' is_wp_error.
     *
     * @param mixed $thing Object to check.
     * @return bool
     */
    function is_wp_error(mixed $thing): bool
    {
        return $thing instanceof \WP_Error;
    }
}

if (!function_exists('__')) {
    /**
     * Stub for WordPress' translation function.
     *
     * @param string $text   Text to translate.
     * @param string $domain Text domain.
     * @return string
     */
    function __(string $text, string $domain = 'default'): string
    {
        return $text;
    }
}

if (!function_exists('wp_remote_post')) {
    /**
     * Stub for WordPress' wp_remote_post.
     *
     * When $GLOBALS['__helios_response'] is set to a non-null value, that value is
     * returned directly, allowing individual tests to inject a custom HTTP response
     * or WP_Error without modifying production code.
     * Falls back to a generic 503 response otherwise.
     *
     * @param string $url  URL to post to.
     * @param array  $args Request arguments.
     * @return array|\WP_Error
     */
    function wp_remote_post(string $url, array $args = []): array|\WP_Error
    {
        unset($url, $args);
        if (isset($GLOBALS['__helios_response']) && $GLOBALS['__helios_response'] !== null) {
            return $GLOBALS['__helios_response'];
        }
        return ['response' => ['code' => 503], 'body' => ''];
    }
}

if (!function_exists('wp_remote_get')) {
    /**
     * Stub for WordPress' wp_remote_get.
     *
     * When $GLOBALS['__wp_remote_get_response'] is set to a non-null value, that value
     * is returned directly, allowing individual tests to inject a custom HTTP response.
     * Falls back to a generic 503 response otherwise.
     *
     * @param string $url  URL to GET.
     * @param array  $args Request arguments.
     * @return array|\WP_Error
     */
    function wp_remote_get(string $url, array $args = []): array|\WP_Error
    {
        unset($url, $args);
        if (isset($GLOBALS['__wp_remote_get_response']) && $GLOBALS['__wp_remote_get_response'] !== null) {
            return $GLOBALS['__wp_remote_get_response'];
        }
        return ['response' => ['code' => 503], 'body' => ''];
    }
}

if (!function_exists('wp_remote_retrieve_response_code')) {
    /**
     * Stub for WordPress' wp_remote_retrieve_response_code.
     *
     * @param array|\WP_Error $response HTTP response.
     * @return int
     */
    function wp_remote_retrieve_response_code(array|\WP_Error $response): int
    {
        return (int) ($response['response']['code'] ?? 0);
    }
}

if (!function_exists('wp_remote_retrieve_body')) {
    /**
     * Stub for WordPress' wp_remote_retrieve_body.
     *
     * @param array|\WP_Error $response HTTP response.
     * @return string
     */
    function wp_remote_retrieve_body(array|\WP_Error $response): string
    {
        return (string) ($response['body'] ?? '');
    }
}

if (!class_exists('WP_Error')) {
    /**
     * Stub for WordPress' WP_Error class.
     */
    class WP_Error
    {
        /** @var string */
        private string $code;

        /** @var string */
        private string $message;

        /** @var mixed */
        private mixed $data;

        /**
         * Constructor.
         *
         * @param string $code    Error code.
         * @param string $message Error message.
         * @param mixed  $data    Optional error data.
         */
        public function __construct(string $code = '', string $message = '', mixed $data = '')
        {
            $this->code    = $code;
            $this->message = $message;
            $this->data    = $data;
        }

        /**
         * Returns the error code.
         *
         * @return string
         */
        public function get_error_code(): string
        {
            return $this->code;
        }

        /**
         * Returns the error message.
         *
         * @return string
         */
        public function get_error_message(): string
        {
            return $this->message;
        }
    }
}

if (!function_exists('get_user_meta')) {
    /**
     * Retrieve user meta from the in-memory store.
     *
     * @param int    $user_id  User ID.
     * @param string $meta_key Meta key.
     * @param bool   $single   If true, return a single value instead of an array.
     * @return mixed Stored value, empty string (single mode), or empty array.
     */
    function get_user_meta(int $user_id, string $meta_key = '', bool $single = false): mixed
    {
        if ($single) {
            return $GLOBALS['wp_user_meta'][$user_id][$meta_key] ?? '';
        }

        return isset($GLOBALS['wp_user_meta'][$user_id][$meta_key])
            ? [$GLOBALS['wp_user_meta'][$user_id][$meta_key]]
            : [];
    }
}

if (!function_exists('update_user_meta')) {
    /**
     * Update user meta in the in-memory store.
     *
     * @param int    $user_id    User ID.
     * @param string $meta_key   Meta key.
     * @param mixed  $meta_value Meta value.
     * @return bool Always true (mirrors WordPress behaviour on success).
     */
    function update_user_meta(int $user_id, string $meta_key, mixed $meta_value): bool
    {
        $GLOBALS['wp_user_meta'][$user_id][$meta_key] = $meta_value;
        return true;
    }
}

if (!function_exists('sanitize_key')) {
    /**
     * Stub for WordPress' sanitize_key.
     *
     * @param string $key Key to sanitize.
     * @return string Sanitized key (lowercase letters, numbers, underscores, dashes).
     */
    function sanitize_key(string $key): string
    {
        // Strip disallowed characters first, then lowercase — matching WP core order.
        return strtolower((string) preg_replace('/[^a-zA-Z0-9_\-]/', '', $key));
    }
}

if (!function_exists('current_time')) {
    /**
     * Stub for WordPress' current_time.
     *
     * @param string $type 'mysql' returns a MySQL datetime string; 'timestamp' returns int.
     * @param bool   $gmt  Whether to use GMT. Ignored in tests.
     * @return string|int
     */
    function current_time(string $type, bool $gmt = false): string|int
    {
        unset($gmt);
        if ($type === 'timestamp' || $type === 'U') {
            return time();
        }
        return gmdate('Y-m-d H:i:s');
    }
}

if (!function_exists('wp_salt')) {
    /**
     * Stub for WordPress' wp_salt — returns a fixed deterministic value for tests.
     * In production this returns a secret key from wp-config.php.
     *
     * @param string $scheme Salt scheme (e.g. 'auth', 'secure_auth'). Ignored in tests.
     * @return string Fixed test salt.
     */
    function wp_salt(string $scheme = 'auth'): string
    {
        unset($scheme);
        return 'test-salt-for-unit-tests-only-not-secure';
    }
}

if (!function_exists('absint')) {
    /**
     * Converts a value to a non-negative integer.
     *
     * @param mixed $maybeint Raw value.
     * @return int Non-negative integer.
     */
    function absint(mixed $maybeint): int
    {
        return abs((int) $maybeint);
    }
}

if (!function_exists('get_site_option')) {
    /**
     * Retrieves a site option from the in-memory network options store.
     *
     * @param string $name    Option name.
     * @param mixed  $default Default value when the option is absent.
     * @return mixed Stored value or default.
     */
    function get_site_option(string $name, mixed $default = false): mixed
    {
        return $GLOBALS['wp_site_options'][$name] ?? $default;
    }
}

if (!function_exists('update_site_option')) {
    /**
     * Stores a site option in the in-memory network options store.
     *
     * @param string $name  Option name.
     * @param mixed  $value Option value.
     * @return bool True after storing.
     */
    function update_site_option(string $name, mixed $value): bool
    {
        $GLOBALS['wp_site_options'][$name] = $value;
        return true;
    }
}

if (!function_exists('add_filter')) {
    /**
     * Stub for WordPress' add_filter.
     *
     * @param string   $hook_name Hook name.
     * @param callable $callback  Callback.
     * @param int      $priority  Priority.
     * @param int      $args      Accepted args.
     * @return bool Always true.
     */
    function add_filter(string $hook_name, callable $callback, int $priority = 10, int $args = 1): bool
    {
        $GLOBALS['registered_filters'][$hook_name][] = [
            'callback' => $callback,
            'priority' => $priority,
            'args'     => $args,
        ];
        return true;
    }
}

if (!function_exists('add_menu_page')) {
    /**
     * Stub for WordPress' add_menu_page.
     *
     * @param string   $page_title Page title.
     * @param string   $menu_title Menu title.
     * @param string   $capability Required capability.
     * @param string   $menu_slug  Menu slug.
     * @param callable $callback   Page render callback.
     * @param string   $icon_url   Menu icon URL.
     * @param int|null $position   Menu position.
     * @return string Hook suffix.
     */
    function add_menu_page(
        string $page_title,
        string $menu_title,
        string $capability,
        string $menu_slug,
        ?callable $callback = null,
        string $icon_url = '',
        ?int $position = null
    ): string {
        $GLOBALS['registered_admin_pages'][$menu_slug] = compact(
            'page_title',
            'menu_title',
            'capability',
            'menu_slug',
            'callback',
            'icon_url',
            'position'
        );
        return 'toplevel_page_' . $menu_slug;
    }
}

if (!function_exists('esc_attr')) {
    /**
     * Stub for WordPress' esc_attr.
     *
     * @param string $text Text to escape.
     * @return string HTML attribute-safe string.
     */
    function esc_attr(string $text): string
    {
        return htmlspecialchars($text, ENT_QUOTES, 'UTF-8');
    }
}

if (!function_exists('esc_attr__')) {
    /**
     * Stub for WordPress' esc_attr__.
     *
     * @param string $text   Text to translate and escape.
     * @param string $domain Text domain (ignored).
     * @return string
     */
    function esc_attr__(string $text, string $domain = ''): string
    {
        unset($domain);
        return esc_attr($text);
    }
}

if (!function_exists('checked')) {
    /**
     * Stub for WordPress' checked() helper.
     * Outputs 'checked="checked"' when $checked evaluates to true.
     *
     * @param mixed  $checked  The value to compare.
     * @param mixed  $current  The current value (default true).
     * @param bool   $echo     Whether to echo or return.
     * @return string
     */
    function checked(mixed $checked, mixed $current = true, bool $echo = true): string
    {
        $result = ($checked == $current) ? ' checked="checked"' : '';
        if ($echo) {
            echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        return $result;
    }
}

if (!function_exists('selected')) {
    /**
     * Stub for WordPress' selected() helper.
     *
     * @param mixed  $selected Value to compare.
     * @param mixed  $current  Current value (default true).
     * @param bool   $echo     Whether to echo or return.
     * @return string
     */
    function selected(mixed $selected, mixed $current = true, bool $echo = true): string
    {
        $result = ($selected == $current) ? ' selected="selected"' : '';
        if ($echo) {
            echo $result; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        return $result;
    }
}

if (!function_exists('get_userdata')) {
    /**
     * Stub for WordPress' get_userdata.
     * Returns null (no user found) in tests by default.
     *
     * @param int $user_id User ID.
     * @return \WP_User|false
     */
    function get_userdata(int $user_id): \WP_User|false
    {
        return $GLOBALS['__wp_users'][$user_id] ?? false;
    }
}

if (!class_exists('WP_User')) {
    /**
     * Minimal WP_User stand-in for tests.
     */
    class WP_User
    {
        /**
         * The user's assigned roles.
         *
         * @var string[]
         */
        public array $roles = [];

        /**
         * @param int      $id    User ID.
         * @param string[] $roles Roles to assign.
         */
        public function __construct(public int $ID = 0, array $roles = ['subscriber'])
        {
            $this->roles = $roles;
        }
    }
}

if (!function_exists('wp_safe_redirect')) {
    /**
     * Stub for WordPress' wp_safe_redirect.
     *
     * @param string $location  Redirect URL.
     * @param int    $status    HTTP status code.
     * @param string $x_redirect_by Optional caller name.
     * @return bool Always true.
     */
    function wp_safe_redirect(string $location, int $status = 302, string $x_redirect_by = 'WordPress'): bool
    {
        $GLOBALS['safe_redirects'][] = compact('location', 'status', 'x_redirect_by');
        return true;
    }
}

if (!function_exists('add_query_arg')) {
    /**
     * Stub for WordPress' add_query_arg.
     *
     * @param array<string, mixed>|string $args  Query var key/value pairs.
     * @param string                      $url   URL to append the args to.
     * @return string
     */
    function add_query_arg(array|string $args, string $url = ''): string
    {
        if (is_array($args)) {
            $query = http_build_query($args);
            return $url . (str_contains($url, '?') ? '&' : '?') . $query;
        }
        return $url;
    }
}

if (!function_exists('network_admin_url')) {
    /**
     * Stub for WordPress' network_admin_url.
     *
     * @param string $path URL path.
     * @return string
     */
    function network_admin_url(string $path = ''): string
    {
        return 'https://example.com/wp-admin/network/' . ltrim($path, '/');
    }
}

if (!function_exists('check_admin_referer')) {
    /**
     * Stub for WordPress' check_admin_referer.
     * Always passes in the test environment.
     *
     * @param string $action Nonce action.
     * @param string $query_arg Query argument (unused).
     * @return int Always returns 1.
     */
    function check_admin_referer(string $action = '', string $query_arg = '_wpnonce'): int
    {
        unset($action, $query_arg);
        return 1;
    }
}

if (!function_exists('wp_nonce_field')) {
    /**
     * Stub for WordPress' wp_nonce_field.
     *
     * @param string $action     Nonce action.
     * @param string $name       Nonce form field name.
     * @param bool   $referer    Include referer field.
     * @param bool   $echo       Whether to echo.
     * @return string Nonce field HTML.
     */
    function wp_nonce_field(
        string $action = '',
        string $name = '_wpnonce',
        bool $referer = true,
        bool $echo = true
    ): string {
        $field = '<input type="hidden" id="' . esc_attr($name) . '" name="' . esc_attr($name) . '" value="test_nonce" />';
        if ($echo) {
            echo $field; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
        }
        return $field;
    }
}

if (!function_exists('submit_button')) {
    /**
     * Stub for WordPress' submit_button.
     *
     * @param string $text     Button text.
     * @param string $type     Button type.
     * @param string $name     Button name attribute.
     * @param bool   $wrap     Whether to wrap.
     * @param mixed  $other_attributes Extra HTML attributes.
     * @return void
     */
    function submit_button(
        string $text = '',
        string $type = 'primary',
        string $name = 'submit',
        bool $wrap = true,
        mixed $other_attributes = null
    ): void {
        echo '<input type="submit" name="' . esc_attr($name) . '" value="' . esc_attr($text) . '" class="button button-' . esc_attr($type) . '" />';
    }
}

if (!function_exists('wp_verify_nonce')) {
    /**
     * Stub for WordPress' wp_verify_nonce.
     * Returns 1 (valid) for any nonce in tests.
     *
     * @param string $nonce  The nonce to verify.
     * @param string $action Nonce action.
     * @return int|false 1 or 2 when valid; false when invalid.
     */
    function wp_verify_nonce(string $nonce, string $action = ''): int|false
    {
        if ($nonce === '') {
            return false;
        }

        $overrides = $GLOBALS['wp_nonce_overrides'][$action] ?? [];
        if (($overrides[$nonce] ?? false) === true) {
            return 1;
        }

        return hash_equals(wp_create_nonce($action), $nonce) ? 1 : false;
    }
}

$GLOBALS['wp_site_options'] = $GLOBALS['wp_site_options'] ?? [];
$GLOBALS['registered_admin_pages'] = $GLOBALS['registered_admin_pages'] ?? [];
$GLOBALS['__wp_users'] = $GLOBALS['__wp_users'] ?? [];
$GLOBALS['safe_redirects'] = $GLOBALS['safe_redirects'] ?? [];
$GLOBALS['wpdb_get_results'] = $GLOBALS['wpdb_get_results'] ?? [];
$GLOBALS['transients'] = $GLOBALS['transients'] ?? [];

if (!class_exists('WP_REST_Request')) {
    /**
     * Minimal stub for WP_REST_Request used in unit tests.
     */
    class WP_REST_Request
    {
        /** @var array<string, mixed> */
        private array $params = [];

        /** @var array<string, string> */
        private array $headers = [];

        /**
         * @param string               $method HTTP method.
         * @param string               $route  Route pattern.
         * @param array<string, mixed> $params Initial request params.
         */
        public function __construct(
            private string $method = 'POST',
            private string $route  = '',
            array $params = []
        ) {
            $this->params = $params;
        }

        /**
         * Returns a single parameter value or null.
         *
         * @param string $param Parameter name.
         * @return mixed
         */
        public function get_param(string $param): mixed
        {
            return $this->params[$param] ?? null;
        }

        /**
         * Sets a parameter value.
         *
         * @param string $param Parameter name.
         * @param mixed  $value Parameter value.
         */
        public function set_param(string $param, mixed $value): void
        {
            $this->params[$param] = $value;
        }

        /**
         * Returns a request header value or null.
         *
         * @param string $name Header name.
         */
        public function get_header(string $name): ?string
        {
            return $this->headers[$name] ?? null;
        }

        /**
         * Sets a request header value.
         *
         * @param string $name  Header name.
         * @param string $value Header value.
         */
        public function set_header(string $name, string $value): void
        {
            $this->headers[$name] = $value;
        }
    }
}

if (!class_exists('WP_REST_Response')) {
    /**
     * Minimal stub for WP_REST_Response used in unit tests.
     */
    class WP_REST_Response
    {
        /** @var array<string, string> */
        private array $headers = [];

        /**
         * @param mixed $data   Response data.
         * @param int   $status HTTP status code.
         */
        public function __construct(
            private readonly mixed $data   = null,
            private readonly int   $status = 200
        ) {}

        /**
         * Returns the response data.
         *
         * @return mixed
         */
        public function get_data(): mixed
        {
            return $this->data;
        }

        /**
         * Returns the HTTP status code.
         *
         * @return int
         */
        public function get_status(): int
        {
            return $this->status;
        }

        /**
         * Sets a response header.
         *
         * @param string $name    Header name.
         * @param string $value   Header value.
         * @param bool   $replace Whether to replace an existing header.
         */
        public function header(string $name, string $value, bool $replace = true): void
        {
            if ($replace || ! isset($this->headers[$name])) {
                $this->headers[$name] = $value;
            } else {
                $this->headers[$name] .= ', ' . $value;
            }
        }

        /**
         * Returns the stored response headers.
         *
         * @return array<string, string>
         */
        public function get_headers(): array
        {
            return $this->headers;
        }

        /**
         * Returns a single response header value.
         *
         * @param string $name Header name.
         */
        public function get_header(string $name): ?string
        {
            return $this->headers[$name] ?? null;
        }
    }
}
