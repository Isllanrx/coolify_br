<?php

namespace App\Notifications\VolumeBackup;

use App\Contracts\ThrottledNotification;
use App\Models\NotificationThrottle;
use App\Models\ScheduledVolumeBackup;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * With a warning, it goes to the failure channels: then it is sent at most once a day until a run has no warning again.
 * A failed upload is a warning too: the local archive is a usable backup, but the remote copy is missing.
 */
class BackupSuccess extends CustomEmailNotification implements ThrottledNotification
{
    public string $resourceName;

    public string $target;

    public string $frequency;

    public ?string $url = null;

    public function __construct(public ScheduledVolumeBackup $backup, public ?string $warning = null, public bool $uploadFailed = false)
    {
        $this->onQueue('high');
        $resource = $backup->targetResource();
        $this->resourceName = $resource?->name ?? __('Unknown resource');
        $this->target = $backup->targetType().' '.$backup->targetName();
        $this->frequency = $backup->frequency;

        $this->url = $backup->resourceUrl();
    }

    public function throttleSubject(): ?Model
    {
        return $this->warning ? $this->backup : null;
    }

    public function throttleIntervalMinutes(): int
    {
        return NotificationThrottle::FAILURE_REMINDER_INTERVAL_MINUTES;
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->backup->targetResource();
    }

    public function mailAbility(): string
    {
        return $this->warning ? 'viewSensitive' : 'view';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels($this->warning ? 'backup_failure' : 'backup_success');
    }

    /**
     * @return 'error'|'warning'|'success'
     */
    private function level(): string
    {
        return match (true) {
            $this->uploadFailed => 'error',
            filled($this->warning) => 'warning',
            default => 'success',
        };
    }

    public function title(): string
    {
        return match ($this->level()) {
            'error' => __('Storage backup upload failed'),
            'warning' => __('Storage backup succeeded with a warning'),
            'success' => __('Storage backup successful'),
        };
    }

    public function summary(bool $withWarning = true): string
    {
        $warning = $withWarning ? $this->warning : null;
        if ($this->uploadFailed) {
            return rtrim(__('Storage backup of :p1 (:p2) was created on the server, but the upload to the backup storage failed. The local archive is kept. :p3', ['p1' => $this->target, 'p2' => $this->resourceName, 'p3' => $warning]));
        }

        $summary = __('Storage backup of :p1 (:p2) was successful.', ['p1' => $this->target, 'p2' => $this->resourceName]);

        return $warning ? $summary.__(' Warning: :p1', ['p1' => $warning]) : $summary;
    }

    public function toMail(): MailMessage
    {
        return $this->mail(withWarning: true);
    }

    public function toMailWithoutOutput(object $notifiable): MailMessage
    {
        return $this->mail(withWarning: false);
    }

    private function mail(bool $withWarning): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(match ($this->level()) {
            'error' => __('Coolify: Storage backup upload failed for :p1', ['p1' => $this->resourceName]),
            'warning' => __('Coolify: Storage backup succeeded with a warning for :p1', ['p1' => $this->resourceName]),
            'success' => __('Coolify: Storage backup successfully done for :p1', ['p1' => $this->resourceName]),
        });
        $mail->view('emails.volume-backup-result', [
            'summary' => $this->summary($withWarning),
            'frequency' => $this->frequency,
            'url' => $this->url,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: match ($this->level()) {
                'error' => ':cross_mark: ',
                'warning' => ':warning: ',
                'success' => ':white_check_mark: ',
            }.$this->title(),
            description: $this->summary(),
            color: match ($this->level()) {
                'error' => DiscordMessage::errorColor(),
                'warning' => DiscordMessage::warningColor(),
                'success' => DiscordMessage::successColor(),
            },
        );

        $message->addField(__('common.frequency'), $this->frequency, true);
        if ($this->url) {
            $message->addField(__('common.resource'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $data = ['message' => __('notifications.coolify_summary', ['summary' => $this->summary()])."\n\n".__('notifications.frequency')." {$this->frequency}"];

        if ($this->url) {
            $data['buttons'] = [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]];
        }

        return $data;
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: $this->title(),
            level: $this->level(),
            message: $this->summary().'<br/><br/><b>'.__('notifications.frequency').'</b> '.$this->frequency.'.',
            buttons: $this->url ? [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]] : [],
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: $this->title(),
            description: $this->summary()."\n\n*".__('notifications.frequency')."* {$this->frequency}".($this->url ? "\n\n<{$this->url}|".__('notifications.open_resource_in_coolify_2').'>' : ''),
            color: match ($this->level()) {
                'error' => SlackMessage::errorColor(),
                'warning' => SlackMessage::warningColor(),
                'success' => SlackMessage::successColor(),
            },
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => true,
            'message' => $this->title(),
            'event' => 'volume_backup_success',
            'resource_name' => $this->resourceName,
            'storage' => $this->target,
            'frequency' => $this->frequency,
            'warning' => $this->warning,
            'upload_failed' => $this->uploadFailed,
            'url' => $this->url,
        ];
    }
}
