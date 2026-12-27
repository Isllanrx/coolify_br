<?php

namespace App\Notifications\VolumeBackup;

use App\Contracts\ThrottledNotification;
use App\Models\NotificationThrottle;
use App\Models\ScheduledVolumeBackup;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent on the first failure, then at most once a day until a run of the backup succeeds again.
 */
class BackupFailed extends CustomEmailNotification implements ThrottledNotification
{
    public string $resourceName;

    public string $target;

    public string $frequency;

    public ?string $url = null;

    public function __construct(public ScheduledVolumeBackup $backup, public string $output)
    {
        $this->onQueue('high');
        $resource = $backup->targetResource();
        $this->resourceName = $resource?->name ?? 'Unknown resource';
        $this->target = $backup->targetType().' '.$backup->targetName();
        $this->frequency = $backup->frequency;

        $this->url = $backup->resourceUrl();
    }

    public function throttleSubject(): ?Model
    {
        return $this->backup;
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
        return 'viewSensitive';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('backup_failure');
    }

    public function summary(): string
    {
        return __('notifications.storage_backup_of_target_resource_has', ['target' => $this->target, 'resource' => $this->resourceName]);
    }

    public function toMail(): MailMessage
    {
        return $this->mail($this->output);
    }

    public function toMailWithoutOutput(object $notifiable): MailMessage
    {
        return $this->mail(null);
    }

    private function mail(?string $output): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_action_required_storage_backup_failed', ['name' => $this->resourceName]));
        $mail->view('emails.volume-backup-result', [
            'summary' => $this->summary(),
            'frequency' => $this->frequency,
            'output' => $output,
            'url' => $this->url,
            'reminder' => NotificationThrottle::FAILURE_REMINDER_TEXT,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':cross_mark: '.__('notifications.storage_backup_failed'),
            description: $this->summary(),
            color: DiscordMessage::errorColor(),
            isCritical: true,
        );

        $message->addField(__('common.frequency'), $this->frequency, true);
        $message->addField(__('common.output'), $this->output);
        if ($this->url) {
            $message->addField(__('common.resource'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $data = ['message' => __('notifications.coolify_summary', ['summary' => $this->summary()])."\n\n".__('notifications.frequency')." {$this->frequency}\n\n".__('notifications.reason')."\n{$this->output}"];

        if ($this->url) {
            $data['buttons'] = [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]];
        }

        return $data;
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.storage_backup_failed'),
            level: 'error',
            message: $this->summary().'<br/><br/><b>'.__('notifications.frequency').'</b> '.$this->frequency.'.<br/><b>'.__('notifications.reason').'</b> '.$this->output,
            buttons: $this->url ? [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]] : [],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.storage_backup_failed'),
            level: 'error',
            message: __('notifications.summary_frequency_frequency_reason_output', ['summary' => $this->summary(), 'frequency' => $this->frequency, 'output' => $this->output]),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.storage_backup_failed'),
            level: 'error',
            message: __('notifications.summary_frequency_frequency_reason_output', ['summary' => $this->summary(), 'frequency' => $this->frequency, 'output' => $this->output]),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: __('notifications.storage_backup_failed'),
            description: $this->summary()."\n\n*".__('notifications.frequency')."* {$this->frequency}\n\n*".__('notifications.error_output')."* {$this->output}".($this->url ? "\n\n<{$this->url}|".__('notifications.open_resource_in_coolify_2').'>' : ''),
            color: SlackMessage::errorColor(),
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => 'Storage backup failed',
            'event' => 'volume_backup_failed',
            'resource_name' => $this->resourceName,
            'storage' => $this->target,
            'frequency' => $this->frequency,
            'error_output' => $this->output,
            'url' => $this->url,
        ];
    }
}
