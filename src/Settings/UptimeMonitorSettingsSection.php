<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Settings;

use Nowo\InstanceSettingsBundle\Section\AbstractSettingsSection;
use Nowo\InstanceSettingsBundle\Section\SettingField;
use Symfony\Component\Validator\Constraints\Length;
use Symfony\Component\Validator\Constraints\Range;

/**
 * The `uptime_monitor` Instance Settings section (1.43, REQ-RUNTIME-004): the runtime settings of
 * {@see UptimeMonitorSettings} that may come from the database. Registered only with
 * `runtime_settings.source: instance_settings`. Every field left empty falls back to the bundle configuration
 * ({@see InstanceSettingsUptimeMonitorConfigProvider}). No secret, no URL and no recipient: those settings are
 * env-only.
 */
final class UptimeMonitorSettingsSection extends AbstractSettingsSection
{
    public const TRANSLATION_DOMAIN = 'NowoUptimeMonitorBundle';

    /**
     * `uptime_monitor`.
     */
    public function getName(): string
    {
        return UptimeMonitorSettings::SECTION;
    }

    /**
     * Section title key.
     */
    public function getLabel(): string
    {
        return 'runtime_settings.label';
    }

    /**
     * `NowoUptimeMonitorBundle`.
     */
    public function getTranslationDomain(): string
    {
        return self::TRANSLATION_DOMAIN;
    }

    /**
     * Intro key.
     */
    public function getIntro(): string
    {
        return 'runtime_settings.intro';
    }

    /**
     * `tabler:activity-heartbeat`.
     */
    public function getIcon(): string
    {
        return 'tabler:activity-heartbeat';
    }

    /**
     * Fields in form order; numeric ranges match the clamps of {@see UptimeMonitorConfig}. Switches are choices, so an
     * empty field falls back to the configuration instead of reading as "off".
     *
     * @return iterable<SettingField>
     */
    public function getFields(): iterable
    {
        foreach (UptimeMonitorSettings::runtimeKeys() as $key) {
            $setting = UptimeMonitorSettings::SETTINGS[$key];
            $label   = 'runtime_settings.' . $key;
            $help    = $label . '_help';

            yield match ($setting['type']) {
                'int'   => SettingField::int($key, null, $label, $help, constraints: [new Range(min: $setting['min'] ?? null, max: $setting['max'] ?? null)]),
                'float' => SettingField::float($key, null, $label, $help, constraints: [new Range(min: $setting['min'] ?? null, max: $setting['max'] ?? null)]),
                'bool'  => SettingField::choice($key, ['runtime_settings.yes' => 'true', 'runtime_settings.no' => 'false'], null, $label, $help),
                default => SettingField::string($key, null, $label, $help, constraints: [new Length(max: (int) ($setting['max'] ?? 200))]),
            };
        }
    }
}
