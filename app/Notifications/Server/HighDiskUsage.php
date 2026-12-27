<?php

namespace App\Notifications\Server;

use App\Contracts\ThrottledNotification;
use App\Models\Server;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class HighDiskUsage extends CustomEmailNotification implements ThrottledNotification
{
    /**
     * Percentage points below the threshold that disk usage must reach before a new spike alerts
     * again, so usage that moves around the threshold does not send an alert on every change.
     */
    public const RECOVERY_MARGIN = 5;

    public static function hasRecovered(int|float $diskUsage, int|float $threshold): bool
    {
        return $diskUsage <= $threshold - self::RECOVERY_MARGIN;
    }

    public function __construct(public Server $server, public int $disk_usage, public int $server_disk_usage_notification_threshold)
    {
        $this->onQueue('high');
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->server;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('server_disk_usage');
    }

    public function throttleSubject(): ?Model
    {
        return $this->server;
    }

    public function throttleIntervalMinutes(): int
    {
        return max(1, (int) data_get($this->server, 'settings.server_disk_usage_notification_interval_hours', 24)) * 60;
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_server_name_high_disk_usage_detected', ['name' => $this->server->name]));
        $mail->view('emails.high-disk-usage', [
            'name' => $this->server->name,
            'disk_usage' => $this->disk_usage,
            'threshold' => $this->server_disk_usage_notification_threshold,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':cross_mark: '.__('notifications.high_disk_usage_detected'),
            description: __('notifications.server_name_high_disk_usage_detected', ['name' => $this->server->name]),
            color: DiscordMessage::errorColor(),
            isCritical: true,
        );

        $message->addField(__('common.disk_usage'), "{$this->disk_usage}%", true);
        $message->addField(__('notifications.threshold'), "{$this->server_disk_usage_notification_threshold}%", true);
        $message->addField(__('notifications.what_to_do'), '['.__('common.link').'](https://coolify.io/docs/knowledge-base/server/automated-cleanup)', true);
        $message->addField(__('notifications.change_settings'), '['.__('notifications.threshold').']('.base_url().'/server/'.$this->server->uuid.'#advanced) | ['.__('notifications.notification').']('.base_url().'/notifications/discord)');

        return $message;
    }

    public function toTelegram(): array
    {
        return [
            'message' => __('notifications.coolify_server_name_high_disk_usage', ['name' => $this->server->name])."\n".__('notifications.disk_usage_usage_threshold_threshold', ['usage' => $this->disk_usage, 'threshold' => $this->server_disk_usage_notification_threshold])."\n".__('notifications.please_cleanup_your_disk_to_prevent')."\n".__('notifications.here_are_some_tips').' https://coolify.io/docs/knowledge-base/server/automated-cleanup.',
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.high_disk_usage_detected'),
            level: 'warning',
            message: __('notifications.server_name_high_disk_usage_detected', ['name' => $this->server->name]).'<br/><br/><b>'.__('notifications.disk_usage').'</b> '.$this->disk_usage.'%.<br/><b>'.__('notifications.threshold_2').'</b> '.$this->server_disk_usage_notification_threshold.'%.<br/>'.__('notifications.please_cleanup_your_disk_to_prevent'),
            buttons: [
                'Change settings' => base_url().'/server/'.$this->server->uuid.'#advanced',
                'Tips for cleanup' => 'https://coolify.io/docs/knowledge-base/server/automated-cleanup',
            ],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.high_disk_usage_detected'),
            level: 'warning',
            message: __('notifications.server_name_high_disk_usage_detected_disk', ['name' => $this->server->name, 'disk_usage' => $this->disk_usage, 'server_disk_usage_notification_threshold' => $this->server_disk_usage_notification_threshold]),
            buttons: [
                [
                    'text' => 'Change settings',
                    'url' => base_url().'/server/'.$this->server->uuid.'#advanced',
                ],
                [
                    'text' => 'Tips for cleanup',
                    'url' => 'https://coolify.io/docs/knowledge-base/server/automated-cleanup',
                ],
            ],
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.high_disk_usage_detected'),
            level: 'warning',
            message: __('notifications.server_name_high_disk_usage_detected_disk', ['name' => $this->server->name, 'disk_usage' => $this->disk_usage, 'server_disk_usage_notification_threshold' => $this->server_disk_usage_notification_threshold]),
            buttons: [
                [
                    'text' => 'Change settings',
                    'url' => base_url().'/server/'.$this->server->uuid.'#advanced',
                ],
                [
                    'text' => 'Tips for cleanup',
                    'url' => 'https://coolify.io/docs/knowledge-base/server/automated-cleanup',
                ],
            ],
        );
    }

    public function toSlack(): SlackMessage
    {
        $description = __('notifications.server_name_high_disk_usage_detected', ['name' => $this->server->name])."\n";
        $description .= __('notifications.disk_usage')." {$this->disk_usage}%\n";
        $description .= __('notifications.threshold_2')." {$this->server_disk_usage_notification_threshold}%\n\n";
        $description .= __('notifications.please_cleanup_your_disk_to_prevent')."\n";
        $description .= __('notifications.tips_for_cleanup')." https://coolify.io/docs/knowledge-base/server/automated-cleanup\n";
        $description .= __('notifications.change_settings_2')."\n";
        $description .= '- '.__('notifications.threshold_2').' '.base_url().'/server/'.$this->server->uuid."#advanced\n";
        $description .= '- '.__('notifications.notifications').' '.base_url().'/notifications/slack';

        return new SlackMessage(
            title: __('notifications.high_disk_usage_detected'),
            description: $description,
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => 'High disk usage detected',
            'event' => 'high_disk_usage',
            'server_name' => $this->server->name,
            'server_uuid' => $this->server->uuid,
            'disk_usage' => $this->disk_usage,
            'threshold' => $this->server_disk_usage_notification_threshold,
            'url' => base_url().'/server/'.$this->server->uuid,
        ];
    }
}
