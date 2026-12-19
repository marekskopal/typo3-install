<?php

declare(strict_types=1);

namespace MarekSkopal\Typo3Install\Tests\Generator;

use MarekSkopal\Typo3Install\Generator\SiteConfigGenerator;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;

#[CoversClass(SiteConfigGenerator::class)]
final class SiteConfigGeneratorTest extends TestCase
{
    private string $tempDir;

    protected function setUp(): void
    {
        $this->tempDir = sys_get_temp_dir() . '/typo3-install-test-' . uniqid();
        mkdir($this->tempDir, 0755, true);
    }

    protected function tearDown(): void
    {
        $this->removeDir($this->tempDir);
    }

    public function testGenerateCreatesSiteConfig(): void
    {
        $config = [
            'project_name' => 'Test Web',
            'machine_name' => 'test-web',
            'hostname' => 'testweb.cz',
            'dev_ssl_port' => '4200',
            'languages' => ['cs', 'en'],
            'default_language' => 'cs',
        ];

        $generator = new SiteConfigGenerator();
        $generator->generate($config, $this->tempDir);

        $file = $this->tempDir . '/config/sites/test-web/config.yaml';
        self::assertFileExists($file);

        $content = file_get_contents($file);
        self::assertIsString($content);
        self::assertStringContainsString('rootPageId: 1', $content);
        self::assertStringContainsString('websiteTitle: Test Web', $content);
        self::assertStringContainsString("base: '%env(TYPO3_BASE_URL)%'", $content);
        self::assertStringNotContainsString('baseVariants', $content);
        self::assertStringContainsString('  - typo3/seo-sitemap', $content);
        self::assertStringContainsString('      sitemap.xml: 1533906435', $content);
        self::assertStringContainsString("    index: ''", $content);
        self::assertStringContainsString('    base: /en/', $content);
        self::assertStringNotContainsString('type: uri', $content);
        self::assertStringContainsString('locale: cs_CZ', $content);
        self::assertStringContainsString('locale: en_US', $content);
        self::assertStringContainsString('languageId: 0', $content);
        self::assertStringContainsString('languageId: 1', $content);
        self::assertStringContainsString("errorContentSource: 't3://page?uid=3'", $content);
    }

    public function testMsWebSetDependsOnTheOtherSets(): void
    {
        $this->writeSet('vendor/marekskopal/typo3-core', 'MsCore', 'marekskopal/typo3-core');
        $this->writeSet('vendor/marekskopal/typo3-faq', 'MsFaq', 'marekskopal/typo3-faq');
        $this->writeSet('packages/ms_web', 'MsWeb', 'marekskopal/typo3-web', "label: MS - Web\n");

        $config = [
            'project_name' => 'Test Web',
            'machine_name' => 'test-web',
            'hostname' => 'testweb.cz',
            'languages' => ['cs'],
            'default_language' => 'cs',
            'extensions' => [
                ['name' => 'marekskopal/typo3-core', 'version' => '^14.1'],
                ['name' => 'marekskopal/typo3-faq', 'version' => '^1.0'],
            ],
        ];
        // a second run must not add a second dependencies block
        (new SiteConfigGenerator())->generate($config, $this->tempDir);
        (new SiteConfigGenerator())->generate($config, $this->tempDir);

        $setConfig = file_get_contents($this->tempDir . '/packages/ms_web/Configuration/Sets/MsWeb/config.yaml');
        self::assertSame(
            "name: marekskopal/typo3-web\nlabel: MS - Web\ndependencies:\n"
            . "  - typo3/fluid-styled-content\n  - typo3/seo-sitemap\n"
            . "  - marekskopal/typo3-faq\n  - marekskopal/typo3-core\n",
            $setConfig,
        );
    }

    public function testCspAllowsGoogleFontsOnlyWithTheExtension(): void
    {
        $config = [
            'project_name' => 'Test',
            'machine_name' => 'test',
            'hostname' => 'test.com',
            'languages' => ['en'],
            'default_language' => 'en',
            'extensions' => [['name' => 'marekskopal/typo3-google-font', 'version' => '^1.2']],
        ];

        (new SiteConfigGenerator())->generate($config, $this->tempDir);
        $csp = file_get_contents($this->tempDir . '/config/sites/test/csp.yaml');
        self::assertIsString($csp);
        self::assertStringContainsString('inheritDefault: true', $csp);
        self::assertStringContainsString('https://fonts.gstatic.com', $csp);

        (new SiteConfigGenerator())->generate([...$config, 'extensions' => []], $this->tempDir);
        $csp = file_get_contents($this->tempDir . '/config/sites/test/csp.yaml');
        self::assertIsString($csp);
        self::assertStringNotContainsString('fonts.googleapis.com', $csp);
    }

    public function testDefaultLanguageIsFirst(): void
    {
        $config = [
            'project_name' => 'Test',
            'machine_name' => 'test',
            'hostname' => 'test.com',
            'dev_ssl_port' => '4200',
            'languages' => ['cs', 'en', 'de'],
            'default_language' => 'en',
        ];

        $generator = new SiteConfigGenerator();
        $generator->generate($config, $this->tempDir);

        $content = file_get_contents($this->tempDir . '/config/sites/test/config.yaml');
        self::assertIsString($content);

        // English should be languageId 0 (default), Czech and German should follow
        $enPos = strpos($content, 'locale: en_US');
        $csPos = strpos($content, 'locale: cs_CZ');
        self::assertIsInt($enPos);
        self::assertIsInt($csPos);
        self::assertLessThan($csPos, $enPos);
    }

    private function writeSet(string $extDir, string $setDir, string $name, string $rest = ''): void
    {
        $dir = $this->tempDir . '/' . $extDir . '/Configuration/Sets/' . $setDir;
        mkdir($dir, 0755, true);
        file_put_contents($dir . '/config.yaml', 'name: ' . $name . "\n" . $rest);
    }

    private function removeDir(string $dir): void
    {
        if (!is_dir($dir)) {
            return;
        }

        $items = scandir($dir);
        foreach ($items as $item) {
            if ($item === '.' || $item === '..') {
                continue;
            }
            $path = $dir . '/' . $item;
            if (is_dir($path)) {
                $this->removeDir($path);
            } else {
                unlink($path);
            }
        }
        rmdir($dir);
    }
}
