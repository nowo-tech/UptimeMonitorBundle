<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Ui;

use DateTimeImmutable;
use DateTimeZone;
use Nowo\UptimeMonitorBundle\Entity\CheckResult;
use Nowo\UptimeMonitorBundle\Entity\Monitor;
use Nowo\UptimeMonitorBundle\Enum\CheckStatus;
use Nowo\UptimeMonitorBundle\Security\SecretRedactor;
use Nowo\UptimeMonitorBundle\Translation\UptimeTranslation;
use Symfony\Contracts\Translation\TranslatorInterface;

use function intdiv;
use function max;

/**
 * Since 1.47: the monitor page header meta line (`web_ui.monitor_show.header.meta`, template variable
 * `monitor_header_meta`) and the "since" of the status badge (`web_ui.monitor_show.header.status_since`, variable
 * `monitor_status_since`). Pure functions of the monitor, its latest check and the request time: no state, no query
 * (the "since" is the stored {@see Monitor::getStatusChangedAt()}, never an event scan).
 */
final class MonitorHeaderMeta
{
    /**
     * The "X ago" translation key and count of an age in seconds (the boundaries of the servers page: under a minute
     * in seconds, under an hour in minutes, under a day in hours, then days; a negative age reads 0 s).
     *
     * @return array{0: string, 1: int} Translation key (domain NowoUptimeMonitorBundle) and its `%count%`
     */
    public static function agoParts(int $seconds): array
    {
        return match (true) {
            $seconds < 60    => ['servers.ago.seconds', max(0, $seconds)],
            $seconds < 3600  => ['servers.ago.minutes', intdiv($seconds, 60)],
            $seconds < 86400 => ['servers.ago.hours', intdiv($seconds, 3600)],
            default          => ['servers.ago.days', intdiv($seconds, 86400)],
        };
    }

    /**
     * The header meta of the monitor: type, interval, the latest check time and its age at `$now`, and the composed,
     * translated line "<target> · <type> · every N s · last check X ago" (the target masked; "not checked yet" before
     * the first check). The line is plain text (UiKit escapes the intro).
     *
     * @return array{type: string, type_label: string, interval_seconds: int, last_checked_at: DateTimeImmutable|null, last_checked_ago_seconds: int|null, text: string}
     */
    public static function meta(Monitor $monitor, ?CheckResult $latest, DateTimeImmutable $now, TranslatorInterface $translator): array
    {
        $type      = $monitor->getType()->value;
        $typeLabel = $translator->trans('form.monitor.type.' . $type, [], UptimeTranslation::DOMAIN);
        $checkedAt = $latest?->getCheckedAt();
        $ago       = $checkedAt instanceof DateTimeImmutable ? $now->getTimestamp() - $checkedAt->getTimestamp() : null;
        if ($ago === null) {
            $lastCheck = $translator->trans('monitor.show.header_not_checked', [], UptimeTranslation::DOMAIN);
        } else {
            [$key, $count] = self::agoParts($ago);
            $lastCheck     = $translator->trans('monitor.show.header_last_check', [
                '%ago%' => $translator->trans($key, ['%count%' => $count], UptimeTranslation::DOMAIN),
            ], UptimeTranslation::DOMAIN);
        }

        return [
            'type'                     => $type,
            'type_label'               => $typeLabel,
            'interval_seconds'         => $monitor->getIntervalSeconds(),
            'last_checked_at'          => $checkedAt,
            'last_checked_ago_seconds' => $ago,
            'text'                     => $translator->trans('monitor.show.header_meta', [
                '%target%'     => SecretRedactor::maskUrl($monitor->getTarget()),
                '%type%'       => $typeLabel,
                '%seconds%'    => $monitor->getIntervalSeconds(),
                '%last_check%' => $lastCheck,
            ], UptimeTranslation::DOMAIN),
        ];
    }

    /**
     * When the status the page shows started: the stored time of the last status change, only while the monitor's
     * known status is the status of its latest check (null otherwise: never checked, cleared data, or no change stored
     * yet), so the badge never pairs a status with the time of another one.
     */
    public static function sinceAt(Monitor $monitor, ?CheckStatus $shownStatus): ?DateTimeImmutable
    {
        $known = $monitor->getLastKnownStatus();

        return $shownStatus instanceof CheckStatus && $known === $shownStatus ? $monitor->getStatusChangedAt() : null;
    }

    /**
     * The badge "since" of the monitor page: the change time, whether it is today at `$now` (both in `$timezone`, the
     * Twig date time zone the rest of the page uses), the translated text ("since 10:42" today, "since 2026-12-24
     * 09:10" otherwise) and the template of the live script (the "today" text with a `%time%` placeholder).
     *
     * @return array{at: DateTimeImmutable, today: bool, text: string, template: string}|null Null without a stored change for the shown status
     */
    public static function statusSince(
        Monitor $monitor,
        ?CheckResult $latest,
        DateTimeImmutable $now,
        DateTimeZone $timezone,
        string $timeFormat,
        string $dateFormat,
        TranslatorInterface $translator,
    ): ?array {
        $at = self::sinceAt($monitor, $latest?->getStatus());
        if (!$at instanceof DateTimeImmutable) {
            return null;
        }

        // @igor-ignore - DateTimeImmutable::setTimezone() returns a copy; no shared service is mutated.
        $local = $at->setTimezone($timezone);
        $today = $local->format('Y-m-d') === $now->setTimezone($timezone)->format('Y-m-d');

        return [
            'at'    => $at,
            'today' => $today,
            'text'  => $today
                ? $translator->trans('monitor.show.status_since_time', ['%time%' => $local->format($timeFormat)], UptimeTranslation::DOMAIN)
                : $translator->trans('monitor.show.status_since_date', ['%date%' => $local->format($dateFormat)], UptimeTranslation::DOMAIN),
            'template' => $translator->trans('monitor.show.status_since_time', ['%time%' => '%time%'], UptimeTranslation::DOMAIN),
        ];
    }

    /**
     * What the live script needs to write a "since" of its own (since 1.47, whenever `header.status_since` is on, also
     * without a stored change, so a change seen live can show one): the "today" template (`%time%`), the other-day
     * template (`%date%`), the page's render date and the zone name, both of the Twig date time zone. The script fills
     * them with the `H:i` / `Y-m-d H:i` wall clock of the change in that zone.
     *
     * @return array{template: string, date_template: string, today: string, zone: string}
     */
    public static function liveSince(DateTimeImmutable $now, DateTimeZone $timezone, TranslatorInterface $translator): array
    {
        return [
            'template'      => $translator->trans('monitor.show.status_since_time', ['%time%' => '%time%'], UptimeTranslation::DOMAIN),
            'date_template' => $translator->trans('monitor.show.status_since_date', ['%date%' => '%date%'], UptimeTranslation::DOMAIN),
            'today'         => $now->setTimezone($timezone)->format('Y-m-d'),
            'zone'          => $timezone->getName(),
        ];
    }
}
