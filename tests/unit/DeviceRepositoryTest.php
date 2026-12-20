<?php

/**
 * Tests for device fingerprint updates.
 *
 * @package Starisian\Sparxstar\Sirus\Tests\Unit
 */

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus\Tests\Unit;

use Starisian\Sparxstar\Sirus\core\DeviceRepository;

final class DeviceRepositoryTest extends SirusTestCase
{
    /**
     * @dataProvider fingerprintUpdateCases
     */
    public function testFingerprintUpdateRowCounts(
        int|false $updated,
        ?string $storedHash,
        bool $succeeds,
        int $expectedReads
    ): void {
        $wpdb = new class ($updated, $storedHash) extends \wpdb {
            public int $reads = 0;

            public function __construct(private int|false $updated, private ?string $storedHash) {}

            public function query(string $query): int|false
            {
                return $this->updated;
            }

            public function get_row(string $query, string $output = OBJECT): ?object
            {
                $this->reads++;
                if ($this->storedHash === null) {
                    return null;
                }

                return (object) [
                    'device_id' => 'device-1',
                    'fingerprint_hash' => $this->storedHash,
                    'environment_json' => '{}',
                    'first_seen' => 1,
                    'last_seen' => 1,
                    'trust_level' => 'anonymous',
                ];
            }
        };
        $repository = new DeviceRepository($wpdb);

        try {
            $repository->updateFingerprintHash('device-1', 'new-hash');
            $this->assertTrue($succeeds, 'Expected the update to fail.');
        } catch (\RuntimeException $exception) {
            $this->assertFalse($succeeds, 'Expected the update to succeed.');
            $this->assertSame('[Sirus] Device fingerprint and drift update failed.', $exception->getMessage());
        }

        $this->assertSame($expectedReads, $wpdb->reads);
    }

    public static function fingerprintUpdateCases(): array
    {
        return [
            'one row updated' => [1, null, true, 0],
            'concurrent update' => [0, 'new-hash', true, 1],
            'missing device' => [0, null, false, 1],
            'conflicting fingerprint' => [0, 'other-hash', false, 1],
            'database error' => [false, 'new-hash', false, 0],
            'unexpected row count' => [2, 'new-hash', false, 0],
        ];
    }
}
