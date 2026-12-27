<?php

namespace App\Notifications\VolumeBackup;

use App\Models\ScheduledVolumeBackup;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Carbon;

class BackupMissing extends CustomEmailNotification
{
    public string $resourceName;

    public string $target;

    public ?string $url = null;

    public function __construct(public ScheduledVolumeBackup $backup, public ?Carbon $lastExecutionAt)
    {
        $this->onQueue('high');
        $resource = $backup->targetResource();
        $this->resourceName = $resource?->name ?? 'Unknown resource';
        $this->target = $backup->targetType().' '.$backup->targetName();

        $this->url = $backup->resourceUrl();
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->backup->targetResource();
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('backup_failure');
    }

    public function summary(): string
    {
        return __('notifications.the_enabled_storage_backup_schedule_for', ['target' => $this->target, 'resource' => $this->resourceName, 'days' => $this->backup->missing_backup_notification_days]);
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.coolify_action_required_no_recent_storage', ['name' => $this->resourceName]))
            ->view('emails.volume-backup-missing', [
                'summary' => $this->summary(),
                'last_execution_at' => $this->lastExecutionAt?->toDateTimeString(),
                'url' => $this->url,
            ]);
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':warning: '.__('notifications.scheduled_storage_backup_missing'),
            description: $this->summary(),
            color: DiscordMessage::errorColor(),
            isCritical: true,
        );

        if ($this->url) {
            $message->addField(__('common.resource'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $data = ['message' => __('notifications.coolify_summary', ['summary' => $this->summary()])];

        if ($this->url) {
            $data['buttons'] = [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]];
        }

        return $data;
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.scheduled_storage_backup_missing'),
            level: 'error',
            message: $this->summary(),
            buttons: $this->url ? [['text' => __('notifications.open_resource_in_coolify_2'), 'url' => $this->url]] : [],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.scheduled_storage_backup_missing'),
            level: 'error',
            message: $this->summary(),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.scheduled_storage_backup_missing'),
            level: 'error',
            message: $this->summary(),
            buttons: $this->url ? [['text' => 'Open resource in Coolify', 'url' => $this->url]] : [],
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: __('notifications.scheduled_storage_backup_missing'),
            description: $this->summary().($this->url ? "\n\n<{$this->url}|".__('notifications.open_resource_in_coolify_2').'>' : ''),
            color: SlackMessage::errorColor(),
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => 'Scheduled storage backup missing',
            'event' => 'volume_backup_missing',
            'resource_name' => $this->resourceName,
            'storage' => $this->target,
            'backup_uuid' => $this->backup->uuid,
            'days' => $this->backup->missing_backup_notification_days,
            'last_execution_at' => $this->lastExecutionAt?->toDateTimeString(),
            'url' => $this->url,
        ];
    }
}
