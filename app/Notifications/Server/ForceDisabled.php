<?php

namespace App\Notifications\Server;

use App\Models\Server;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class ForceDisabled extends CustomEmailNotification
{
    public function __construct(public Server $server)
    {
        $this->onQueue('high');
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->server;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('server_force_disabled');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_server_name_disabled_because_it', ['name' => $this->server->name]));
        $mail->view('emails.server-force-disabled', [
            'name' => $this->server->name,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':cross_mark: '.__('common.server_disabled'),
            description: __('notifications.server_name_disabled_because_it_is', ['name' => $this->server->name]),
            color: DiscordMessage::errorColor(),
        );

        $message->addField(__('notifications.please_update_your_subscription_to_enable_the'), '['.__('common.link').'](https://app.coolify.io/subscription)');

        return $message;
    }

    public function toTelegram(): array
    {
        return [
            'message' => __('notifications.coolify_server_name_disabled_because_it', ['name' => $this->server->name])."\n ".__('notifications.all_automations_and_integrations_are_stopped')."\n".__('notifications.please_update_your_subscription_to_enable').' ['.__('common.here').'](https://app.coolify.io/subscription).',
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('common.server_disabled'),
            level: 'error',
            message: __('notifications.server_name_disabled_because_it_is', ['name' => $this->server->name])."\n ".__('notifications.all_automations_and_integrations_are_stopped').'<br/>'.__('notifications.please_update_your_subscription_to_enable').' ['.__('common.here').'](https://app.coolify.io/subscription).',
        );
    }

    public function toSlack(): SlackMessage
    {
        $title = __('common.server_disabled');
        $description = __('notifications.server_name_disabled_because_it_is', ['name' => $this->server->name])."\n";
        $description .= __('notifications.all_automations_and_integrations_are_stopped')."\n\n";
        $description .= __('notifications.please_update_your_subscription_to_enable_the_server').' https://app.coolify.io/subscription';

        return new SlackMessage(
            title: $title,
            description: $description,
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => __('Server (:p1) disabled because it is not paid! All automations and integrations are stopped.', ['p1' => $this->server->name]),
            'event' => 'server_force_disabled',
            'server_name' => $this->server->name,
            'server_uuid' => $this->server->uuid,
            'url' => base_url().'/server/'.$this->server->uuid,
        ];
    }
}
