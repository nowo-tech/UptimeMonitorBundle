<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Tests\Unit\Settings;

use Nowo\InstanceSettingsBundle\Section\SettingField;
use Nowo\InstanceSettingsBundle\Section\SettingType;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettings;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorSettingsSection;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Yaml\Yaml;

use function array_map;
use function dirname;
use function iterator_to_array;

/**
 * REQ-RUNTIME-004 (1.43): the `uptime_monitor` Instance Settings section offers exactly the runtime settings (never an
 * env-only one, never a secret), with translated labels.
 */
#[CoversClass(UptimeMonitorSettingsSection::class)]
final class UptimeMonitorSettingsSectionTest extends TestCase
{
    public function testSectionMetadata(): void
    {
        $section = new UptimeMonitorSettingsSection();

        self::assertSame('uptime_monitor', $section->getName());
        self::assertSame('runtime_settings.label', $section->getLabel());
        self::assertSame('NowoUptimeMonitorBundle', $section->getTranslationDomain());
        self::assertSame('runtime_settings.intro', $section->getIntro());
        self::assertSame('tabler:activity-heartbeat', $section->getIcon());
    }

    public function testFieldsAreTheRuntimeSettingsOnly(): void
    {
        $fields = iterator_to_array((new UptimeMonitorSettingsSection())->getFields(), false);

        self::assertSame(UptimeMonitorSettings::runtimeKeys(), array_map(static fn (SettingField $f): string => $f->name, $fields));
        $catalogue = Yaml::parseFile(dirname(__DIR__, 3) . '/src/Resources/translations/NowoUptimeMonitorBundle.en.yaml');
        foreach ($fields as $field) {
            self::assertFalse($field->secret, $field->name);
            self::assertNull($field->default, $field->name . ': empty falls back to the configuration');
            self::assertArrayHasKey((string) $field->label, $catalogue);
            self::assertArrayHasKey((string) $field->help, $catalogue);
            $expected = match (UptimeMonitorSettings::SETTINGS[$field->name]['type']) {
                'int'   => SettingType::Int,
                'float' => SettingType::Float,
                'bool'  => SettingType::Choice,
                default => SettingType::String,
            };
            self::assertSame($expected, $field->type, $field->name);
        }
        foreach (['runtime_settings.label', 'runtime_settings.intro', 'runtime_settings.yes', 'runtime_settings.no'] as $key) {
            self::assertArrayHasKey($key, $catalogue);
        }
    }
}
