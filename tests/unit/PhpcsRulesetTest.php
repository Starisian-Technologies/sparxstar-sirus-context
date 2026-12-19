<?php

declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus\Tests\Unit;

use PHPUnit\Framework\TestCase;

final class PhpcsRulesetTest extends TestCase
{
    public function testDistributionRulesetsMatchActiveDiagnosticsAndFixes(): void
    {
        $root = dirname(__DIR__, 2);
        $directory = sys_get_temp_dir() . '/sirus-phpcs-' . bin2hex(random_bytes(8));
        self::assertTrue(mkdir($directory, 0o700));
        $fixture = $directory . '/Example.php';
        $source = <<<'PHP'
<?php
declare(strict_types=1);

namespace Starisian\Sparxstar\Sirus;

class Example
{
    public function getDevice(): array
    {
      return ['id' => 'sample'];
    }
}

PHP;

        try {
            self::assertNotFalse(file_put_contents($fixture, $source));
            $diagnostics = [];
            $fixes = [];

            foreach (['phpcs.xml', 'phpcs.xml.dist', 'phpcbf.xml.dist'] as $standard) {
                $options = ' --standard=' . escapeshellarg($root . '/' . $standard)
                    . ' --basepath=' . escapeshellarg($directory)
                    . ' --parallel=1 -q ' . escapeshellarg($fixture);
                $output = [];
                $status = 0;
                exec(escapeshellarg($root . '/vendor/bin/phpcs') . $options . ' --report=json', $output, $status);
                self::assertGreaterThan(0, $status, implode("\n", $output));
                $diagnostics[] = json_decode(implode("\n", $output), true, 512, JSON_THROW_ON_ERROR);

                $output = [];
                exec(escapeshellarg($root . '/vendor/bin/phpcbf') . $options, $output, $status);
                self::assertSame(1, $status, implode("\n", $output));
                $fixes[] = file_get_contents($fixture);
                self::assertNotFalse(file_put_contents($fixture, $source));
            }

            self::assertSame($diagnostics[0], $diagnostics[1]);
            self::assertSame($diagnostics[0], $diagnostics[2]);
            self::assertSame($fixes[0], $fixes[1]);
            self::assertSame($fixes[0], $fixes[2]);
            self::assertStringContainsString("        return ['id' => 'sample'];", $fixes[0]);
            self::assertStringContainsString('class Example', $fixes[0]);
            self::assertStringNotContainsString('final class Example', $fixes[0]);
            self::assertStringContainsString('function getDevice()', $fixes[0]);
            self::assertStringNotContainsString('array(', $fixes[0]);
        } finally {
            @unlink($fixture);
            @rmdir($directory);
        }
    }
}
