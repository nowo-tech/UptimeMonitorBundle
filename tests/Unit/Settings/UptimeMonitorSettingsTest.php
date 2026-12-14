<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Settings;

use Nowo\UptimeMonitorBundle\DependencyInjection\Configuration;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Config\Definition\Processor;

use function array_key_exists;
use function array_keys;
use function array_merge;
use function explode;
use function file_get_contents;
use function in_array;
use function is_array;
use function preg_match_all;
use function sort;
use function sprintf;
use function trim;

use const PREG_SET_ORDER;

/**
 * REQ-RUNTIME-004 rule 5 (1.43): the settings are declared in code and in docs/CONFIGURATION.md, both lists match, and
 * every declared default is the configuration default. Rules 6 and 8: security controls and outbound targets are
 * env-only.
 */
#[CoversClass(UptimeMonitorSettings::class)]
final class UptimeMonitorSettingsTest extends TestCase
{
    public function testRuntimeAndEnvOnlyKeysPartitionTheSettings(): void
    {
        $runtime = UptimeMonitorSettings::runtimeKeys();
        $envOnly = UptimeMonitorSettings::envOnlyKeys();

        self::assertCount(17, $runtime);
        $all = array_merge($runtime, $envOnly);
        sort($all);
        $declared = array_keys(UptimeMonitorSettings::settings());
        sort($declared);
        self::assertSame($declared, $all);
        self::assertSame(UptimeMonitorSettings::SETTINGS, UptimeMonitorSettings::settings());

        $settings = self::declared();
        foreach ($runtime as $key) {
            $setting = $settings[$key];
            self::assertFalse($setting['secret'], $key . ': no secret is DB-capable in this bundle');
            if (in_array($setting['type'], ['int', 'float'], true)) {
                self::assertArrayHasKey('min', $setting, $key);
                self::assertArrayHasKey('max', $setting, $key);
            }
        }
    }

    public function testSecurityControlsAndOutboundTargetsAreEnvOnly(): void
    {
        foreach ([
            'checks.block_private_urls',
            'checks.max_timeout_seconds',
            'checks.max_body_bytes',
            'checks.max_redirects',
            'checks.max_scan_seconds',
            'push.max_body_bytes',
            'push.signature_window_seconds',
            'push.min_push_seconds',
            'security.allow_unauthenticated',
            'security.roles',
            'status_page.default_public',
            'notifications.webhook.url',
            'notifications.slack.webhook_url',
            'notifications.email.from',
            'notifications.email.to',
            'ui.bootstrap.js_url',
            'ui.tailwind.cdn_script',
            'runtime_settings.source',
        ] as $key) {
            self::assertTrue(self::declared()[$key]['env_only'], $key);
        }
        self::assertTrue(self::declared()['notifications.slack.webhook_url']['secret'], 'the Slack URL carries the token');
    }

    public function testDeclaredDefaultsAreTheConfigurationDefaults(): void
    {
        $config = (new Processor())->processConfiguration(new Configuration(), [[]]);

        foreach (UptimeMonitorSettings::SETTINGS as $key => $setting) {
            $node  = $config;
            $found = true;
            foreach (explode('.', $setting['config']) as $segment) {
                if (!is_array($node) || !array_key_exists($segment, $node)) {
                    $found = false;
                    break;
                }
                $node = $node[$segment];
            }
            self::assertTrue($found, sprintf('%s: configuration path %s exists', $key, $setting['config']));
            if ($setting['type'] === 'float') {
                self::assertEquals($node, $setting['default'], $key);
                continue;
            }
            self::assertSame($node, $setting['default'], $key);
        }
    }

    public function testConfigurationDocumentListsEverySettingWithTheSameEnvOnlyFlag(): void
    {
        $doc = (string) file_get_contents(__DIR__ . '/../../../docs/CONFIGURATION.md');
        preg_match_all('/^\| `([a-z0-9_.]+)` \| [^|]+ \| [^|]+ \| (yes|no) \| (yes|no) \|/m', $doc, $rows, PREG_SET_ORDER);

        $documented = [];
        foreach ($rows as $row) {
            $documented[$row[1]] = ['secret' => $row[2] === 'yes', 'env_only' => $row[3] === 'yes'];
        }

        foreach (UptimeMonitorSettings::SETTINGS as $key => $setting) {
            self::assertArrayHasKey($key, $documented, $key . ' is in the docs/CONFIGURATION.md settings table');
            self::assertSame($setting['secret'], $documented[$key]['secret'], $key . ' secret');
            self::assertSame($setting['env_only'], $documented[$key]['env_only'], $key . ' env-only');
        }
        self::assertSame(array_keys(UptimeMonitorSettings::SETTINGS), array_keys($documented), 'same order, nothing extra');
        self::assertNotSame('', trim($doc));
    }

    /**
     * The declared settings, typed loosely so each assertion checks the data, not the constant's static type.
     *
     * @return array<string, array<string, mixed>>
     */
    private static function declared(): array
    {
        return UptimeMonitorSettings::settings();
    }
}
