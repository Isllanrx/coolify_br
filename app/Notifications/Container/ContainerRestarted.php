<?php

namespace App\Notifications\Container;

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

class ContainerRestarted extends CustomEmailNotification implements ThrottledNotification
{
    /**
     * When $restartedResource is set, a restart loop of that resource sends at most one notification per hour.
     */
    public function __construct(public string $name, public Server $server, public ?string $url = null, public ?Model $restartedResource = null)
    {
        $this->onQueue('high');
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->restartedResource ?? $this->server;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('status_change');
    }

    public function throttleSubject(): ?Model
    {
        return $this->restartedResource;
    }

    public function throttleIntervalMinutes(): int
    {
        return 60;
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_a_resource_name_has_been', ['name' => $this->name, 'server' => $this->server->name]));
        $mail->view('emails.container-restarted', [
            'containerName' => $this->name,
            'serverName' => $this->server->name,
            'url' => $this->url,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':warning: '.__('notifications.resource_restarted'),
            description: __('notifications.name_has_been_restarted_automatically_on', ['name' => $this->name, 'server' => $this->server->name]),
            color: DiscordMessage::infoColor(),
        );

        if ($this->url) {
            $message->addField(__('common.resource'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $message = __('notifications.coolify_a_resource_name_has_been', ['name' => $this->name, 'server' => $this->server->name]);
        $payload = [
            'message' => $message,
        ];
        if ($this->url) {
            $payload['buttons'] = [
                [
                    [
                        'text' => __('notifications.check_proxy_in_coolify'),
                        'url' => $this->url,
                    ],
                ],
            ];
        }

        return $payload;
    }

    public function toPushover(): PushoverMessage
    {
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => __('notifications.check_proxy_in_coolify'),
                'url' => $this->url,
            ];
        }

        return new PushoverMessage(
            title: __('notifications.resource_restarted'),
            level: 'warning',
            message: __('notifications.a_resource_name_has_been_restarted_automatically', ['name' => $this->name, 'server' => $this->server->name]),
            buttons: $buttons,
        );
    }

    public function toNtfy(): NtfyMessage
    {
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => 'Check Resource in Coolify',
                'url' => $this->url,
            ];
        }

        return new NtfyMessage(
            title: __('notifications.resource_restarted'),
            message: __('notifications.a_resource_name_has_been_restarted', ['name' => $this->name, 'name_2' => $this->server->name]),
            buttons: $buttons,
            level: 'warning',
        );
    }

    public function toGotify(): GotifyMessage
    {
        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => 'Check Resource in Coolify',
                'url' => $this->url,
            ];
        }

        return new GotifyMessage(
            title: __('notifications.resource_restarted'),
            message: __('notifications.a_resource_name_has_been_restarted', ['name' => $this->name, 'name_2' => $this->server->name]),
            buttons: $buttons,
            level: 'warning',
        );
    }

    public function toSlack(): SlackMessage
    {
        $title = __('notifications.resource_restarted');
        $description = __('notifications.a_resource_name_has_been_restarted_automatically', ['name' => $this->name, 'server' => $this->server->name]);

        if ($this->url) {
            $description .= "\n*".__('notifications.resource_url').'* '.$this->url;
        }

        return new SlackMessage(
            title: $title,
            description: $description,
            color: SlackMessage::warningColor()
        );
    }

    public function toWebhook(): array
    {
        $data = [
            'success' => true,
            'message' => 'Resource restarted automatically',
            'event' => 'container_restarted',
            'container_name' => $this->name,
            'server_name' => $this->server->name,
            'server_uuid' => $this->server->uuid,
        ];

        if ($this->url) {
            $data['url'] = $this->url;
        }

        return $data;
    }
}
