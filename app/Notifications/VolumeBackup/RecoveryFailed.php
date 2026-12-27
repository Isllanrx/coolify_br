<?php

namespace App\Notifications\VolumeBackup;

use App\Jobs\VolumeBackupRecoveryJob;
use App\Models\ScheduledVolumeBackupExecution;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class RecoveryFailed extends CustomEmailNotification
{
    public string $resourceName;

    public string $target;

    public string $reason;

    public bool $containersStopped;

    public ?string $url = null;

    public function __construct(public ScheduledVolumeBackupExecution $execution)
    {
        $this->onQueue('high');
        $backup = $execution->scheduledVolumeBackup;
        $resource = $backup?->targetResource();
        $this->resourceName = $resource?->name ?? 'Unknown resource';
        $this->target = $backup ? $backup->targetType().' '.$backup->targetName() : 'Unknown storage';
        $this->reason = match ($execution->recovery_error) {
            VolumeBackupRecoveryJob::CATEGORY_S3_AUTH => __('notifications.s3_credentials_were_rejected'),
            VolumeBackupRecoveryJob::CATEGORY_S3_BUCKET => __('notifications.s3_bucket_is_missing'),
            VolumeBackupRecoveryJob::CATEGORY_REMOTE_COMMAND => __('notifications.a_command_on_the_server_failed'),
            default => __('notifications.unknown_error'),
        };
        $this->containersStopped = (bool) $execution->stop_recovery_pending;

        $this->url = $backup?->resourceUrl();
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->execution->scheduledVolumeBackup?->targetResource();
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('backup_failure');
    }

    public function summary(): string
    {
        $summary = __('notifications.recovery_after_the_storage_backup_of', ['target' => $this->target, 'resource' => $this->resourceName, 'reason' => $this->reason]);

        return $this->containersStopped
            ? $summary.' '.__('notifications.the_containers_stopped_for_the_backup')
            : $summary.' '.__('notifications.the_partial_s3_upload_was_not');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_action_required_storage_backup_recovery_failed', ['name' => $this->resourceName]));
        $mail->view('emails.volume-backup-recovery-failed', [
            'summary' => $this->summary(),
            'url' => $this->url,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':cross_mark: '.__('notifications.storage_backup_recovery_failed'),
            description: $this->summary(),
            color: DiscordMessage::errorColor(),
            isCritical: $this->containersStopped,
        );

        if ($this->url) {
            $message->addField(__('common.resource'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $data = ['message' => __('notifications.coolify_action_required_summary', ['summary' => $this->summary()])];

        if ($this->url) {
            $data['buttons'] = [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]];
        }

        return $data;
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.storage_backup_recovery_failed'),
            level: 'error',
            message: __('notifications.summary', ['summary' => $this->summary()]),
            buttons: $this->url ? [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]] : [],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.storage_backup_recovery_failed'),
            level: 'error',
            message: __('notifications.summary', ['summary' => $this->summary()]),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.storage_backup_recovery_failed'),
            level: 'error',
            message: __('notifications.summary', ['summary' => $this->summary()]),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: __('notifications.coolify_action_required_storage_backup_recovery'),
            description: $this->summary().($this->url ? "\n\n<{$this->url}|".__('notifications.open_resource_in_coolify_2').'>' : ''),
            color: SlackMessage::errorColor(),
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => 'Storage backup recovery failed',
            'event' => 'volume_backup_recovery_failed',
            'resource_name' => $this->resourceName,
            'storage' => $this->target,
            'execution_uuid' => $this->execution->uuid,
            'reason' => $this->execution->recovery_error,
            'containers_stopped' => $this->containersStopped,
            'url' => $this->url,
        ];
    }
}
