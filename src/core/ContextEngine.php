<?php

/**
 * ContextEngine - Builds and caches the SirusContext for the current request.
 *
 * Hard rules:
 *   - current() returns a valid SirusContext or throws ContextBootException.
 *   - current() NEVER returns null and NEVER returns a partial context.
 *   - ContextBootException MUST NEVER be caught and swallowed by callers.
 *   - When PHP_SAPI === 'cli', a fixed CLI system context is returned.
 *
 * @package Starisian\Sparxstar\Sirus
 */

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus\core;

if (! defined('ABSPATH')) {
    exit;
}

use Starisian\Sparxstar\Infrastructure\DTOs\CredentialTier;
use Starisian\SparxstarUEC\includes\SparxstarUECSessionManager;
use Starisian\Sparxstar\Infrastructure\DTOs\TrustLevelPrimitive;
use Starisian\Sparxstar\Infrastructure\Exceptions\ContextBootException;

/**
 * Responsible for assembling a fully resolved SirusContext.
 * Reads the device cookie from the superglobal only in this class.
 */
final class ContextEngine
{
    /**
     * Keep the PHP session credential out of localized scripts and pulses.
     *
     * @return array{string, ?string, ?string} Public session identifier and bound device credentials.
     */
    private static function resolveSession(?DeviceRecord $device = null): array
    {
        $active = session_status() === PHP_SESSION_ACTIVE;
        $scope  = self::siteSuffix();
        $id     = SparxstarUECSessionManager::get('sirus_session_id' . $scope);
        if (session_status() !== PHP_SESSION_ACTIVE) {
            throw new ContextBootException('[Sirus] Context session could not be established.');
        }
        try {
            if ($id === null) {
                $id = wp_generate_uuid4();
                SparxstarUECSessionManager::set_all([ 'sirus_session_id' . $scope => $id ]);
            }
            $bound  = SparxstarUECSessionManager::get('sirus_device_id' . $scope);
            $secret = SparxstarUECSessionManager::get('sirus_device_secret' . $scope);
            if ($device !== null && ($bound !== $device->device_id || $secret !== $device->device_secret)) {
                // Rotate the PHP bearer credential, retaining the public continuity ID.
                if (headers_sent() || ! session_regenerate_id(true)) {
                    throw new ContextBootException('[Sirus] Device session rotation failed.');
                }
                $bound  = $device->device_id;
                $secret = $device->device_secret;
                SparxstarUECSessionManager::set_all([
                    'sirus_device_id' . $scope     => $bound,
                    'sirus_device_secret' . $scope => $secret,
                ]);
            }
            return [ $id, $bound, $secret ];
        } finally {
            if (! $active) {
                session_write_close();
            }
        }
    }

    /** WordPress blog IDs are unique across networks in one installation. */
    private static function siteSuffix(): string
    {
        $blog = get_current_blog_id();
        return $blog === 1 ? '' : '_' . $blog;
    }

    public static function deviceCookieName(): string
    {
        return 'spx_device_id' . self::siteSuffix();
    }

    /**
     * Retrieve credentials bound to the current server session.
     *
     * @return array{string, string}
     */
    public static function sessionDeviceCredentials(): array
    {
        [ , $device_id, $device_secret ] = self::resolveSession();
        return [ $device_id ?? '', $device_secret ?? '' ];
    }

    /**
     * Returns a standardized context payload array for the current request.
     *
     * This is the single canonical public output method for external consumers.
     * Output shape is fixed — no optional keys, no dynamic structure drift.
     *
     * @return array{
     *     context_id: string,
     *     environment_id: string,
     *     network_id: string,
     *     site_id: string,
     *     device_id: string,
     *     session_id: string,
     *     identity_id: string|null,
     *     authority_id: string|null,
     *     issued_at: int,
     *     expires: int
     * }
     */
    public static function getContext(): array
    {
        $ctx = self::current();
        return [
            'context_id'     => $ctx->context_id,
            'environment_id' => $ctx->environment_id,
            'network_id'     => $ctx->network_id,
            'site_id'        => $ctx->site_id,
            'device_id'      => $ctx->device_id,
            'session_id'     => $ctx->session_id,
            'identity_id'    => $ctx->identity_id,
            'authority_id'   => $ctx->authority_id,
            'issued_at'      => $ctx->issued_at,
            'expires'        => $ctx->expires,
        ];
    }

    /**
     * Returns the SirusContext for the current request, building it once and caching.
     *
     * CLI requests receive a fixed system context per spec:
     *   identity_id  = "SYSTEM"
     *   trust_score  = 1.0
     *   trust_level  = "NORMAL"
     *   authority_id = "GLOBAL"
     *   device_id    = "CLI"
     *
     * Expired contexts are evicted from the cache and rebuilt transparently so that
     * stale authority / capability data is never served.
     *
     * @throws ContextBootException If context cannot be established. MUST NOT be swallowed.
     * @return SirusContext A valid, fully-resolved context.
     */
    public static function current(): SirusContext
    {
        // CLI system context — always trust_score 1.0 with SYSTEM identity.
        if (PHP_SAPI === 'cli') {
            return self::buildCliContext();
        }

        try {
            $cached = ContextCache::get();

            // Evict expired context so downstream code always receives a fresh one.
            if ($cached instanceof SirusContext && ($cached->isExpired() || $cached->site_id !== (string) get_current_blog_id())) {
                ContextCache::clear();
                $cached = null;
            }

            if ($cached instanceof SirusContext) {
                return $cached;
            }

            $context = self::build();
            ContextCache::set($context);
            return $context;
        } catch (ContextBootException $e) {
            // Re-throw: ContextBootException MUST NEVER be swallowed.
            throw $e;
        } catch (\Throwable $e) {
            // phpcs:disable WordPress.Security.EscapeOutput.ExceptionNotEscaped -- static message; $e is the chained previous exception passed for logging, never echoed as HTML
            throw new ContextBootException(
                '[Sirus] ContextBootException: context could not be established.',
                0,
                $e
            );
            // phpcs:enable WordPress.Security.EscapeOutput.ExceptionNotEscaped
        }
    }

    /**
     * Builds the fixed CLI system context per spec.
     *
     * CLI context is never cached — it is always freshly constructed because CLI
     * requests are typically short-lived and do not share request-level state.
     */
    private static function buildCliContext(): SirusContext
    {
        $issued_at = time();

        return new SirusContext(
            context_id:     'CLI-' . $issued_at,
            environment_id: 'cli',
            network_id:     '1',
            site_id:        '1',
            device_id:      'CLI',
            session_id:     'CLI',
            identity_id:    'SYSTEM',
            authority_id:   'GLOBAL',
            role_set:       [],
            capabilities:   [],
            credential_tier: CredentialTier::AUTHORITY,
            trust_level:    TrustLevelPrimitive::NORMAL,
            trust_score:    1.0,
            issued_at:      $issued_at,
            expires:        0,
        );
    }

    /**
     * Builds a SirusContext from an already-resolved DeviceRecord, primes the
     * request-level cache, and returns it.
     *
     * Call this immediately after resolving a device in the REST controller so
     * that every subsequent call to ContextEngine::current() within the same PHP
     * request is guaranteed to reference the same device. Without this explicit
     * binding the cookie-based build() path might resolve a different device_id.
     *
     * @param DeviceRecord $device The resolved and persisted device record.
     *
     * @throws \RuntimeException If the supplied device has an empty device_id.
     * @return SirusContext A fully initialized context seeded with the device.
     */
    public static function buildFromDevice(DeviceRecord $device): SirusContext
    {
        if ($device->device_id === '') {
            throw new \RuntimeException(
                '[Sirus] Hard fail: device context is missing. buildFromDevice() requires a resolved device_id.'
            );
        }

        $context_id     = wp_generate_uuid4();
        $environment_id = hash('sha256', (string) get_bloginfo('url'));
        $network_id     = function_exists('get_current_network_id')
            ? (string) get_current_network_id()
            : '1';
        $site_id        = (string) get_current_blog_id();
        [ $session_id ] = self::resolveSession($device);

        $issued_at = time();
        $expires   = $issued_at + 300;

        $trust_score = TrustResolver::evaluate($device);

        // If DeviceContinuity flagged this record with step_up_required (fingerprint
        // changed on a verified device), propagate STEP_UP_REQUIRED to the context
        // trust_level rather than deriving a level from the numeric score alone.
        $trust_level = $device->step_up_required
            ? StepUpPolicy::TRUST_LEVEL_STEP_UP_REQUIRED
            : (new TrustEngine())->scoreToLevel($trust_score);

        $context = new SirusContext(
            context_id:     $context_id,
            environment_id: $environment_id,
            network_id:     $network_id,
            site_id:        $site_id,
            device_id:      $device->device_id,
            session_id:     $session_id,
            identity_id:    null,
            authority_id:   null,
            role_set:       [],
            capabilities:   [],
            credential_tier: CredentialTier::tryFrom($device->trust_level) ?? CredentialTier::ANONYMOUS,
            trust_level:    TrustLevelPrimitive::from($trust_level),
            trust_score:    $trust_score,
            issued_at:      $issued_at,
            expires:        $expires,
        );

        // Prime the request-level cache so ContextEngine::current() returns the
        // same context instance throughout this request.
        ContextCache::set($context);

        return $context;
    }

    /**
     * Assembles a fresh SirusContext from the current WordPress/request environment.
     */
    public static function build(): SirusContext
    {
        $context_id     = wp_generate_uuid4();
        $environment_id = hash('sha256', (string) get_bloginfo('url'));
        $network_id     = function_exists('get_current_network_id')
            ? (string) get_current_network_id()
            : '1';
        $site_id = (string) get_current_blog_id();

        // Cookie access is intentionally isolated to this class.
        // phpcs:ignore WordPress.Security.ValidatedSanitizedInput.InputNotSanitized
        $raw_cookie = isset($_COOKIE[self::deviceCookieName()]) ? sanitize_text_field(
            wp_unslash((string) $_COOKIE[self::deviceCookieName()])
        ) : '';
        // Validate UUID v4 format to prevent arbitrary strings from reaching the DB.
        $device_id = wp_is_uuid($raw_cookie, 4)
            ? $raw_cookie
            : wp_generate_uuid4();

        [ $session_id, $bound ] = self::resolveSession();

        // A UUID cookie alone must never confer a stored credential tier.
        global $wpdb;
        if ($bound === $device_id && $wpdb instanceof \wpdb) {
            $record = (new DeviceRepository($wpdb))->findByDeviceId($device_id);
            if ($record !== null && $record->isActive()) {
                return self::buildFromDevice($record);
            }
        }

        $trust_result = (new TrustEngine())->compute([]);
        $trust_level  = $trust_result['trust_level'];
        $trust_score  = $trust_result['trust_score'];
        $identity_id  = null;
        $authority_id = null;
        $role_set     = [];
        $capabilities = [];
        $issued_at    = time();
        $expires      = $issued_at + 300;

        return new SirusContext(
            context_id:     $context_id,
            environment_id: $environment_id,
            network_id:     $network_id,
            site_id:        $site_id,
            device_id:      $device_id,
            session_id:     $session_id,
            identity_id:    $identity_id,
            authority_id:   $authority_id,
            role_set:       $role_set,
            capabilities:   $capabilities,
            credential_tier: CredentialTier::ANONYMOUS,
            trust_level:    TrustLevelPrimitive::from($trust_level),
            trust_score:    $trust_score,
            issued_at:      $issued_at,
            expires:        $expires,
        );
    }
}
