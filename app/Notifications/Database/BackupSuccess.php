<?php

namespace App\Notifications\Database;

use App\Enums\BackupTrigger;
use App\Models\ScheduledDatabaseBackup;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class BackupSuccess extends CustomEmailNotification
{
    public string $name;

    public string $frequency;

    public BackupTrigger $trigger = BackupTrigger::Scheduled;

    public function __construct(ScheduledDatabaseBackup $backup, public $database, public $database_name, BackupTrigger $trigger = BackupTrigger::Scheduled)
    {
        $this->onQueue('high');
        $this->trigger = $trigger;

        $this->name = $database->name;
        $this->frequency = $backup->frequency;
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->database instanceof Model ? $this->database : null;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('backup_success');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_backup_successfully_done_for_name', ['name' => $this->database->name]));
        $mail->view('emails.backup-success', [
            'name' => $this->name,
            'database_name' => $this->database_name,
            'frequency' => $this->frequency,
            'trigger' => $this->trigger->label(),
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':white_check_mark: '.__('notifications.database_backup_successful'),
            description: __('notifications.database_backup_for_name_db_db_was', ['name' => $this->name, 'db' => $this->database_name]),
            color: DiscordMessage::successColor(),
        );

        $message->addField(__('common.frequency'), $this->frequency, true);
        $message->addField(__('notifications.trigger'), $this->trigger->label(), true);

        return $message;
    }

    public function toTelegram(): array
    {
        $message = "Coolify: Database backup for {$this->name} (db:{$this->database_name}) with frequency of {$this->frequency} was successful.\nTrigger: {$this->trigger->label()}";

        return [
            'message' => $message,
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.database_backup_successful'),
            level: 'success',
            message: __('notifications.database_backup_for_name_db_database_name_was_successful_frequency', ['name' => $this->name, 'database_name' => $this->database_name, 'frequency' => $this->frequency, 'label' => $this->trigger->label()]),
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.database_backup_successful'),
            level: 'success',
            message: __('notifications.database_backup_for_name_db_database_name_was_successful', ['name' => $this->name, 'database_name' => $this->database_name, 'frequency' => $this->frequency]),
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.database_backup_successful'),
            level: 'success',
            message: __('notifications.database_backup_for_name_db_database_name_was_successful', ['name' => $this->name, 'database_name' => $this->database_name, 'frequency' => $this->frequency]),
        );
    }

    public function toSlack(): SlackMessage
    {
        $title = __('notifications.database_backup_successful');
        $description = __('notifications.database_backup_for_name_db_db_was', ['name' => $this->name, 'db' => $this->database_name]);

        $description .= "\n\n*".__('notifications.frequency').'* '.$this->frequency;
        $description .= "\n\n*Trigger:* {$this->trigger->label()}";

        return new SlackMessage(
            title: $title,
            description: $description,
            color: SlackMessage::successColor()
        );
    }

    public function toWebhook(): array
    {
        $url = $this->database->link() ?? base_url();

        return [
            'success' => true,
            'message' => 'Database backup successful',
            'event' => 'backup_success',
            'database_name' => $this->name,
            'database_uuid' => $this->database->uuid,
            'database_type' => $this->database_name,
            'frequency' => $this->frequency,
            'trigger' => $this->trigger->value,
            'url' => $url,
        ];
    }
}
