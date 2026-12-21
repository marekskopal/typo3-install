<?php

declare(strict_types=1);

namespace MarekSkopal\Typo3Install\Tests\Generator;

use MarekSkopal\Typo3Install\Generator\ProjectFilesGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(ProjectFilesGenerator::class)]
final class ProjectFilesGeneratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/typo3-install-test-' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        exec('rm -rf ' . escapeshellarg($this->tempDir));
    }

    public function testDeployScriptIsExecutable(): void
    {
        (new ProjectFilesGenerator())->generate([], $this->tempDir);

        $deploy = $this->tempDir . '/bin/deploy.sh';
        self::assertFileExists($deploy);
        self::assertTrue(is_executable($deploy));

        $contents = file_get_contents($deploy);
        self::assertIsString($contents);
        self::assertStringStartsWith("#!/bin/bash\n", $contents);
        self::assertStringContainsString('vendor/bin/typo3 extension:setup', $contents);
    }
}
