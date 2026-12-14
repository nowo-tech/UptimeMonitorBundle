<?php

declare(strict_types=1);

namespace Nowo\UptimeMonitorBundle\Notification\Channel;

use Nowo\UptimeMonitorBundle\Notification\NotificationChannelInterface;
use Nowo\UptimeMonitorBundle\Notification\UptimeAlert;
use Nowo\UptimeMonitorBundle\Settings\ConfiguredUptimeMonitorConfigProvider;
use Nowo\UptimeMonitorBundle\Settings\UptimeMonitorConfigProviderInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Email;

use function is_array;

/**
 * Sends uptime alerts by email through Symfony Mailer.
 *
 * Since 1.43 the switches (`notifications.enabled`, `notifications.email.enabled`) are asked from the settings port on
 * every alert (REQ-RUNTIME-004). The sender and the recipients stay env-only (rule 8): a settings admin cannot send the
 * alerts, which name monitors and their targets, to an address of their choice.
 */
final readonly class EmailNotificationChannel implements NotificationChannelInterface
{
    private UptimeMonitorConfigProviderInterface $settings;

    /**
     * @param array<string, mixed> $notificationsConfig
     * @param UptimeMonitorConfigProviderInterface|null $settings 1.43: the runtime settings port; null = $notificationsConfig
     */
    public function __construct(
        #[Autowire('%nowo_uptime_monitor.notifications%')]
        private array $notificationsConfig,
        private ?MailerInterface $mailer = null,
        ?UptimeMonitorConfigProviderInterface $settings = null,
    ) {
        $this->settings = $settings ?? new ConfiguredUptimeMonitorConfigProvider(['notifications' => $notificationsConfig]);
    }

    /**
     * Returns the channel key (`email`).
     */
    public function getName(): string
    {
        return 'email';
    }

    /**
     * Whether notifications and email are enabled and a mailer is available.
     */
    public function isEnabled(): bool
    {
        $settings = $this->settings->current();

        return $settings->notificationsEnabled()
            && $settings->channelEnabled('email')
            && $this->mailer instanceof MailerInterface;
    }

    /**
     * Emails the alert to the configured recipients.
     *
     * @return bool False when the channel is disabled
     */
    public function send(UptimeAlert $alert): bool
    {
        if (!$this->isEnabled()) {
            return false;
        }

        $config = $this->notificationsConfig['email'] ?? [];
        $from   = (string) ($config['from'] ?? '');
        $to     = $config['to'] ?? [];

        if ($from === '' || !is_array($to) || $to === [] || !$this->mailer instanceof MailerInterface) {
            return false;
        }

        $email = (new Email())
            ->from($from)
            ->to(...array_map(strval(...), $to))
            ->subject($alert->getSubject())
            ->text($alert->getMessage());

        $this->mailer->send($email);

        return true;
    }
}
