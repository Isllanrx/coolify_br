<?php

namespace App\Notifications\Server;

use App\Models\Server;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class Unreachable extends CustomEmailNotification
{
    protected bool $isRateLimited = false;

    public function __construct(public Server $server)
    {
        $this->onQueue('high');
        $this->isRateLimited = isEmailRateLimited(
            limiterKey: 'server-unreachable:'.$this->server->id,
        );
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->server;
    }

    public function via(object $notifiable): array
    {
        if ($this->isRateLimited) {
            return [];
        }

        return $notifiable->getEnabledChannels('server_unreachable');
    }

    public function toMail(): ?MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_your_server_name_is_unreachable_2', ['name' => $this->server->name]));
        $mail->view('emails.server-lost-connection', [
            'name' => $this->server->name,
        ]);

        return $mail;
    }

    public function toDiscord(): ?DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':cross_mark: '.__('common.server_unreachable'),
            description: __('notifications.your_server_name_is_unreachable', ['name' => $this->server->name]),
            color: DiscordMessage::errorColor(),
        );

        $message->addField(__('notifications.important'), __('notifications.we_automatically_try_to_revive_your'));

        return $message;
    }

    public function toTelegram(): ?array
    {
        return [
            'message' => __('notifications.coolify_your_server_name_is_unreachable', ['name' => $this->server->name]),
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('common.server_unreachable'),
            level: 'error',
            message: __('notifications.your_server_name_is_unreachable', ['name' => $this->server->name]).'<br/>'.__('common.all_automations_integrations_are_turned_off').'<br/><br/><b>'.__('notifications.important_2').'</b> '.__('notifications.we_automatically_try_to_revive_your'),
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('common.server_unreachable'),
            message: __('notifications.your_server_name_is_unreachable_all', ['name' => $this->server->name]),
            level: 'error',
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('common.server_unreachable'),
            message: __('notifications.your_server_name_is_unreachable_all', ['name' => $this->server->name]),
            level: 'error',
        );
    }

    public function toSlack(): SlackMessage
    {
        $description = __('notifications.your_server_name_is_unreachable', ['name' => $this->server->name])."\n";
        $description .= __('common.all_automations_integrations_are_turned_off')."\n\n";
        $description .= '*'.__('notifications.important_2').'* '.__('notifications.we_automatically_try_to_revive_your');

        return new SlackMessage(
            title: __('common.server_unreachable'),
            description: $description,
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        $url = base_url().'/server/'.$this->server->uuid;

        return [
            'success' => false,
            'message' => 'Server unreachable',
            'event' => 'server_unreachable',
            'server_name' => $this->server->name,
            'server_uuid' => $this->server->uuid,
            'url' => $url,
        ];
    }
}
