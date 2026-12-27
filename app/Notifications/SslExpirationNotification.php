<?php

namespace App\Notifications;

use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Collection;

class SslExpirationNotification extends CustomEmailNotification
{
    protected Collection $resources;

    protected array $urls = [];

    public function __construct(array|Collection $resources)
    {
        $this->onQueue('high');
        $this->resources = collect($resources);
        $this->urls = $this->resources->mapWithKeys(fn ($resource) => [
            $resource->name => base_url().'/project/'.data_get($resource, 'environment.project.uuid').'/environment/'.data_get($resource, 'environment.uuid')."/database/{$resource->uuid}",
        ])->all();
    }

    /**
     * The email names records of the whole team, so it goes to the members with access to the whole team.
     */
    public function mailResource(object $notifiable): ?Model
    {
        return $notifiable;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('ssl_certificate_renewal');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_action_required_ssl_certificates_renewed'));
        $mail->view('emails.ssl-certificate-renewed', [
            'resources' => $this->resources,
            'urls' => $this->urls,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');

        $message = new DiscordMessage(
            title: '🔒 '.__('common.ssl_certificates_renewed'),
            description: __('notifications.ssl_certificates_have_been_renewed_for_names', ['names' => $resourceNames])."\n\n**".__('notifications.action_required_2').'** '.__('notifications.these_resources_need_to_be_redeployed_manually'),
            color: DiscordMessage::warningColor(),
        );

        foreach ($this->urls as $name => $url) {
            $message->addField($name, '['.__('notifications.view_resource')."]({$url})");
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');
        $message = __('notifications.coolify_ssl_certificates_have_been_renewed', ['names' => $resourceNames])."\n\n".__('notifications.action_required_2').' '.__('notifications.these_resources_need_to_be_redeployed');

        $buttons = [];
        foreach ($this->urls as $name => $url) {
            $buttons[] = [
                'text' => __('notifications.view_name', ['name' => $name]),
                'url' => $url,
            ];
        }

        return [
            'message' => $message,
            'buttons' => $buttons,
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');
        $message = __('notifications.ssl_certificates_have_been_renewed_for', ['names' => $resourceNames]).'<br/><br/>';
        $message .= '<b>'.__('notifications.action_required_2').'</b> '.__('notifications.these_resources_need_to_be_redeployed');

        $buttons = [];
        foreach ($this->urls as $name => $url) {
            $buttons[] = [
                'text' => __('notifications.view_name', ['name' => $name]),
                'url' => $url,
            ];
        }

        return new PushoverMessage(
            title: __('common.ssl_certificates_renewed'),
            level: 'warning',
            message: $message,
            buttons: $buttons,
        );
    }

    public function toNtfy(): NtfyMessage
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');
        $message = "SSL certificates have been renewed for: {$resourceNames}\n\n";
        $message .= 'Action Required: These resources need to be redeployed manually for the new SSL certificates to take effect.';

        $buttons = [];
        foreach ($this->urls as $name => $url) {
            $buttons[] = [
                'text' => "View {$name}",
                'url' => $url,
            ];
        }

        return new NtfyMessage(
            title: __('common.ssl_certificates_renewed'),
            message: $message,
            buttons: $buttons,
            level: 'warning',
        );
    }

    public function toGotify(): GotifyMessage
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');
        $message = "SSL certificates have been renewed for: {$resourceNames}\n\n";
        $message .= 'Action Required: These resources need to be redeployed manually for the new SSL certificates to take effect.';

        $buttons = [];
        foreach ($this->urls as $name => $url) {
            $buttons[] = [
                'text' => "View {$name}",
                'url' => $url,
            ];
        }

        return new GotifyMessage(
            title: __('common.ssl_certificates_renewed'),
            message: $message,
            buttons: $buttons,
            level: 'warning',
        );
    }

    public function toSlack(): SlackMessage
    {
        $resourceNames = $this->resources->pluck('name')->join(', ');
        $description = __('notifications.ssl_certificates_have_been_renewed_for', ['names' => $resourceNames])."\n\n";
        $description .= '**'.__('notifications.action_required_2').'** '.__('notifications.these_resources_need_to_be_redeployed');

        if (! empty($this->urls)) {
            $description .= "\n\n**".__('notifications.resource_urls')."**\n";
            foreach ($this->urls as $name => $url) {
                $description .= "• {$name}: {$url}\n";
            }
        }

        return new SlackMessage(
            title: '🔒 '.__('common.ssl_certificates_renewed'),
            description: $description,
            color: SlackMessage::warningColor()
        );
    }

    public function toWebhook(): array
    {
        $resourceNames = $this->resources->pluck('name');

        return [
            'success' => false,
            'message' => "SSL certificates have been renewed for: {$resourceNames->join(', ')}. These resources need to be redeployed manually for the new SSL certificates to take effect.",
            'event' => 'ssl_certificate_renewal',
            'resources' => $resourceNames->values()->all(),
            'urls' => $this->urls,
            'url' => base_url(),
        ];
    }
}
