<?php

namespace App\Notifications\Database;

use App\Models\ScheduledDatabaseBackup;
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
    public string $databaseName;

    public function __construct(public ScheduledDatabaseBackup $backup, public ?Carbon $lastExecutionAt)
    {
        $this->onQueue('high');
        $this->databaseName = $backup->database?->name ?? $backup->description ?? $backup->uuid;
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->backup->database;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('backup_failure');
    }

    public function toMail(): MailMessage
    {
        return (new MailMessage)
            ->subject(__('notifications.coolify_action_required_no_recent_backup', ['name' => $this->databaseName]))
            ->view('emails.backup-missing', $this->messageData());
    }

    public function toDiscord(): DiscordMessage
    {
        return new DiscordMessage(
            title: ':warning: '.__('notifications.scheduled_database_backup_missing'),
            description: $this->description(),
            color: DiscordMessage::errorColor(),
            isCritical: true,
        );
    }

    public function toTelegram(): array
    {
        return ['message' => 'Coolify: '.$this->description()];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(title: __('notifications.scheduled_database_backup_missing'), level: 'error', message: $this->description());
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(title: __('notifications.scheduled_database_backup_missing'), level: 'error', message: $this->description());
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(title: __('notifications.scheduled_database_backup_missing'), level: 'error', message: $this->description());
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(title: __('notifications.scheduled_database_backup_missing'), description: $this->description(), color: SlackMessage::errorColor());
    }

    public function toWebhook(): array
    {
        return array_merge($this->messageData(), [
            'success' => false,
            'message' => 'Scheduled database backup missing',
            'event' => 'backup_missing',
            'backup_uuid' => $this->backup->uuid,
        ]);
    }

    private function description(): string
    {
        return __('common.the_enabled_backup_schedule_for_name', ['name' => $this->databaseName, 'days' => $this->backup->missing_backup_notification_days]);
    }

    private function messageData(): array
    {
        return [
            'database_name' => $this->databaseName,
            'days' => $this->backup->missing_backup_notification_days,
            'last_execution_at' => $this->lastExecutionAt?->toDateTimeString(),
        ];
    }
}
