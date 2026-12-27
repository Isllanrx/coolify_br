<?php

namespace App\Notifications\ScheduledTask;

use App\Models\ScheduledTask;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class TaskSuccess extends CustomEmailNotification
{
    public ?string $url = null;

    public function __construct(public ScheduledTask $task, public string $output)
    {
        $this->onQueue('high');
        $this->url = $task->url();
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->task->application ?? $this->task->service;
    }

    public function mailAbility(): string
    {
        return 'update';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('scheduled_task_success');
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
        $mail->subject(__('notifications.coolify_scheduled_task_name_succeeded', ['name' => $this->task->name]));
        $mail->view('emails.scheduled-task-success', [
            'task' => $this->task,
            'url' => $this->url,
            'output' => $output,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':white_check_mark: '.__('notifications.scheduled_task_succeeded'),
            description: __('notifications.scheduled_task_name_succeeded', ['name' => $this->task->name]),
            color: DiscordMessage::successColor(),
        );

        if ($this->url) {
            $message->addField(__('notifications.scheduled_task'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $message = __('notifications.coolify_scheduled_task_name_succeeded', ['name' => $this->task->name]);
        if ($this->url) {
            $buttons[] = [
                'text' => __('notifications.open_task_in_coolify'),
                'url' => (string) $this->url,
            ];
        }

        return [
            'message' => $message,
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $message = __('notifications.coolify_scheduled_task_name_succeeded', ['name' => $this->task->name]);
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => __('notifications.open_task_in_coolify'),
                'url' => (string) $this->url,
            ];
        }

        return new PushoverMessage(
            title: __('notifications.scheduled_task_succeeded'),
            level: 'success',
            message: $message,
            buttons: $buttons,
        );
    }

    public function toNtfy(): NtfyMessage
    {
        $message = "Coolify: Scheduled task ({$this->task->name}) succeeded.";
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => 'Open task in Coolify',
                'url' => (string) $this->url,
            ];
        }

        return new NtfyMessage(
            title: __('notifications.scheduled_task_succeeded'),
            level: 'success',
            message: $message,
            buttons: $buttons,
        );
    }

    public function toGotify(): GotifyMessage
    {
        $message = "Coolify: Scheduled task ({$this->task->name}) succeeded.";
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => 'Open task in Coolify',
                'url' => (string) $this->url,
            ];
        }

        return new GotifyMessage(
            title: __('notifications.scheduled_task_succeeded'),
            level: 'success',
            message: $message,
            buttons: $buttons,
        );
    }

    public function toSlack(): SlackMessage
    {
        $title = __('notifications.scheduled_task_succeeded');
        $description = __('notifications.scheduled_task_name_succeeded', ['name' => $this->task->name]);

        if ($this->url) {
            $description .= "\n\n*".__('notifications.task_url').'* '.$this->url;
        }

        return new SlackMessage(
            title: $title,
            description: $description,
            color: SlackMessage::successColor()
        );
    }

    public function toWebhook(): array
    {
        $data = [
            'success' => true,
            'message' => 'Scheduled task succeeded',
            'event' => 'task_success',
            'task_name' => $this->task->name,
            'task_uuid' => $this->task->uuid,
            'output' => $this->output,
        ];

        if ($this->task->application) {
            $data['application_uuid'] = $this->task->application->uuid;
        } elseif ($this->task->service) {
            $data['service_uuid'] = $this->task->service->uuid;
        }

        if ($this->url) {
            $data['url'] = $this->url;
        }

        return $data;
    }
}
