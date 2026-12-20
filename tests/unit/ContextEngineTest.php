<?php

/**
 * Tests for ContextEngine – the main Sirus context builder.
 *
 * @package Starisian\Sparxstar\Sirus\Tests\Unit
 */

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus\Tests\Unit;

use PHPUnit\Framework\TestCase;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use Starisian\Sparxstar\Infrastructure\DTOs\CredentialTier;
use Starisian\Sparxstar\Infrastructure\DTOs\TrustLevelPrimitive;
use Starisian\Sparxstar\Infrastructure\Exceptions\ContextBootException;
use Starisian\Sparxstar\Sirus\core\ContextCache;
use Starisian\Sparxstar\Sirus\core\ContextEngine;
use Starisian\Sparxstar\Sirus\core\SirusContext;

/**
 * Validates the context building and caching behavior of ContextEngine.
 */
#[RunTestsInSeparateProcesses]
final class ContextEngineTest extends TestCase
{
    /**
     * Clears both the ContextCache and the device cookie before every test.
     */
    protected function setUp(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
        ContextCache::clear();
        // Ensure no stale cookie bleeds across tests.
        unset($_COOKIE['spx_device_id']);
    }

    public function testBuildThrowsWhenSessionCannotStart(): void
    {
        session_write_close();
        ini_set('session.save_path', sys_get_temp_dir() . '/sirus-missing-session-directory');
        set_error_handler(static fn (): bool => true);

        try {
            $this->expectException(ContextBootException::class);
            ContextEngine::build();
        } finally {
            restore_error_handler();
        }
    }

    public function testDeviceCredentialsRemainBoundToTheServerSession(): void
    {
        $record = new \Starisian\Sparxstar\Sirus\core\DeviceRecord(
            device_id: 'bound-device',
            device_secret: 'bound-secret',
            fingerprint_hash: 'fingerprint',
            environment_json: '{}',
            first_seen: time(),
            last_seen: time(),
            trust_level: 'anonymous',
        );
        $original = session_id();
        $public = ContextEngine::build()->session_id;
        $bound = ContextEngine::buildFromDevice($record);
        $rotated = session_id();
        $this->assertNotSame($original, $rotated);
        $this->assertSame($public, $bound->session_id);
        ContextEngine::buildFromDevice($record);
        $this->assertSame($rotated, session_id());

        $primary_cookie = ContextEngine::deviceCookieName();
        $GLOBALS['current_blog_id'] = 2;
        try {
            $this->assertNotSame($primary_cookie, ContextEngine::deviceCookieName());
            $this->assertSame(['', ''], ContextEngine::sessionDeviceCredentials());
            $other = ContextEngine::buildFromDevice(new \Starisian\Sparxstar\Sirus\core\DeviceRecord(
                device_id: 'other-device',
                device_secret: 'other-secret',
                fingerprint_hash: 'other-fingerprint',
                environment_json: '{}',
                first_seen: time(),
                last_seen: time(),
                trust_level: 'anonymous',
            ));
            $this->assertNotSame($public, $other->session_id);
            $this->assertNotSame($rotated, session_id());
        } finally {
            $GLOBALS['current_blog_id'] = 1;
        }
        $this->assertSame($public, ContextEngine::build()->session_id);
        session_write_close();

        $this->assertSame(
            ['bound-device', 'bound-secret'],
            ContextEngine::sessionDeviceCredentials()
        );
    }

    /**
     * current() returns a SirusContext instance.
     */
    public function testCurrentReturnsSirusContext(): void
    {
        $ctx = ContextEngine::current();

        $this->assertInstanceOf(SirusContext::class, $ctx);
    }

    /**
     * ContextCache stores an instance and returns the same reference.
     * (current() in CLI mode always returns a fresh system context; the caching
     * path is verified here via ContextCache directly.)
     */
    public function testCacheStoreAndRetrieveReturnsSameInstance(): void
    {
        $ctx = ContextEngine::build();
        ContextCache::set($ctx);

        $this->assertSame($ctx, ContextCache::get());
    }

    /**
     * After clearing the cache, current() returns a new (different) instance.
     */
    public function testCurrentRebuildsAfterCacheClear(): void
    {
        $first = ContextEngine::current();
        ContextCache::clear();
        $second = ContextEngine::current();

        $this->assertNotSame($first, $second);
    }

    /**
     * A built context always has non-empty context_id, device_id and session_id.
     */
    public function testBuiltContextHasRequiredIdentifiers(): void
    {
        $ctx = ContextEngine::build();

        $this->assertNotEmpty($ctx->context_id);
        $this->assertNotEmpty($ctx->device_id);
        $this->assertNotEmpty($ctx->session_id);
    }

    /**
     * A freshly built context has trust_level 'NORMAL' (TrustEngine with no signals)
     * and no identity or authority.
     */
    public function testBuiltContextDefaultsToNormalTrust(): void
    {
        $ctx = ContextEngine::build();

        $this->assertSame('NORMAL', $ctx->trust_level->value);
        $this->assertNull($ctx->identity_id);
        $this->assertNull($ctx->authority_id);
    }

    /**
     * context_id must be a UUID v4 string.
     */
    public function testBuiltContextIdIsUuidV4Format(): void
    {
        $ctx   = ContextEngine::build();
        $regex = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

        $this->assertTrue((bool) preg_match($regex, $ctx->context_id));
    }

    /**
     * A valid UUID v4 cookie is used as the device_id.
     */
    public function testValidDeviceCookieIsUsedAsDeviceId(): void
    {
        $valid_uuid                     = 'a1b2c3d4-e5f6-4789-8abc-def012345678';
        $_COOKIE['spx_device_id']       = $valid_uuid;

        ContextCache::clear();
        $ctx = ContextEngine::build();

        $this->assertSame($valid_uuid, $ctx->device_id);
    }

    /**
     * An invalid (non-UUID v4) cookie is replaced with a freshly generated UUID.
     */
    public function testInvalidDeviceCookieIsIgnored(): void
    {
        $_COOKIE['spx_device_id'] = 'not-a-valid-uuid';

        ContextCache::clear();
        $ctx   = ContextEngine::build();
        $regex = '/^[0-9a-f]{8}-[0-9a-f]{4}-4[0-9a-f]{3}-[89ab][0-9a-f]{3}-[0-9a-f]{12}$/i';

        $this->assertTrue((bool) preg_match($regex, $ctx->device_id));
        $this->assertNotSame('not-a-valid-uuid', $ctx->device_id);

        unset($_COOKIE['spx_device_id']);
    }

    /**
     * expires is set in the future relative to issued_at.
     */
    public function testExpiresIsAfterIssuedAt(): void
    {
        $ctx = ContextEngine::build();

        $this->assertGreaterThan($ctx->issued_at, $ctx->expires);
    }

    /**
     * site_id is always a numeric string (current blog ID).
     */
    public function testSiteIdIsNumericString(): void
    {
        $ctx = ContextEngine::build();

        $this->assertIsNumeric($ctx->site_id);
    }

    // ── buildFromDevice() ─────────────────────────────────────────────────────

    /**
     * buildFromDevice() returns a SirusContext using the supplied device_id.
     */
    public function testBuildFromDeviceUsesDeviceId(): void
    {
        $record = new \Starisian\Sparxstar\Sirus\core\DeviceRecord(
            device_id:        'fixed-device-uuid',
            device_secret:    'aabbccddeeff00112233445566778899aabbccddeeff00112233445566778899',
            fingerprint_hash: 'abc123',
            environment_json: '{}',
            first_seen:       time() - 10,
            last_seen:        time(),
            trust_level:      'device',
        );

        $ctx = ContextEngine::buildFromDevice($record);

        $this->assertSame('fixed-device-uuid', $ctx->device_id);
    }

    /**
     * buildFromDevice() primes the ContextCache so ContextCache::get() returns the same instance.
     * (In CLI mode current() returns the fixed system context, not the cached web context;
     * the cache is verified directly.)
     */
    public function testBuildFromDevicePrimesContextCache(): void
    {
        $record = new \Starisian\Sparxstar\Sirus\core\DeviceRecord(
            device_id:        'primed-device-uuid',
            device_secret:    'aabbccddeeff00112233445566778899aabbccddeeff00112233445566778899',
            fingerprint_hash: 'def456',
            environment_json: '{}',
            first_seen:       time() - 10,
            last_seen:        time(),
            trust_level:      'anonymous',
        );

        $built = ContextEngine::buildFromDevice($record);

        $this->assertSame($built, ContextCache::get());
    }

    /**
     * buildFromDevice() computes trust_score via TrustResolver using credential-level base.
     * 'contributor' trust_level = 0.90 base; no drift, not new session → score 0.90 → NORMAL.
     */
    public function testBuildFromDeviceUsesTrustEngineLevel(): void
    {
        $record = new \Starisian\Sparxstar\Sirus\core\DeviceRecord(
            device_id:        'trusted-device-uuid',
            device_secret:    'aabbccddeeff00112233445566778899aabbccddeeff00112233445566778899',
            fingerprint_hash: 'ghi789',
            environment_json: '{}',
            first_seen:       time() - 10,
            last_seen:        time(),
            trust_level:      'contributor', // base 0.90 in TrustResolver
            drift_score:      0,
        );

        $ctx = ContextEngine::buildFromDevice($record);

        // contributor base = 0.90, no drift, not new session → score 0.90 → NORMAL.
        $this->assertSame('NORMAL', $ctx->trust_level->value);
        $this->assertEqualsWithDelta(0.90, $ctx->trust_score, 0.0001);
    }

    // ── current() expiry eviction ─────────────────────────────────────────────

    /**
     * current() rebuilds the context when the cached one is expired.
     */
    public function testCurrentEvictsExpiredCacheAndRebuilds(): void
    {
        // Manually place an expired context into the cache.
        $expired = new SirusContext(
            context_id:     'old-ctx',
            environment_id: 'env',
            network_id:     '1',
            site_id:        '1',
            device_id:      'old-dev',
            session_id:     'old-sess',
            identity_id:    null,
            authority_id:   null,
            role_set:       [],
            capabilities:   [],
            credential_tier: CredentialTier::ANONYMOUS,
            trust_level:    TrustLevelPrimitive::STEP_UP_REQUIRED,
            trust_score:    1.0,
            issued_at:      1000,
            expires:        1001, // already expired
        );

        ContextCache::set($expired);

        $fresh = ContextEngine::current();

        // Must have returned a different (freshly built) context.
        $this->assertNotSame($expired, $fresh);
        // The fresh context must not be expired.
        $this->assertFalse($fresh->isExpired());
    }

    // ── getContext() ──────────────────────────────────────────────────────────

    /**
     * getContext() returns the fixed-schema output without trust_level.
     */
    public function testGetContextHasFixedSchemaAndNoTrustLevel(): void
    {
        ContextCache::clear();

        $ctx = ContextEngine::getContext();

        $this->assertIsArray($ctx);
        $this->assertArrayHasKey('context_id', $ctx);
        $this->assertArrayHasKey('environment_id', $ctx);
        $this->assertArrayHasKey('network_id', $ctx);
        $this->assertArrayHasKey('site_id', $ctx);
        $this->assertArrayHasKey('device_id', $ctx);
        $this->assertArrayHasKey('session_id', $ctx);
        $this->assertArrayHasKey('identity_id', $ctx);
        $this->assertArrayHasKey('authority_id', $ctx);
        $this->assertArrayHasKey('issued_at', $ctx);
        $this->assertArrayHasKey('expires', $ctx);

        // trust_level must NOT be present in the public output (spec: identity is Helios' domain).
        $this->assertArrayNotHasKey('trust_level', $ctx);
    }
}
