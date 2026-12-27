<?php

namespace App\Notifications;

use App\Models\PersonalAccessToken;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Notifications\Messages\MailMessage;

class ApiTokenExpiringNotification extends CustomEmailNotification
{
    protected string $tokenName;

    protected string $expiresAt;

    protected string $manageUrl;

    public function __construct(public PersonalAccessToken $token)
    {
        $this->onQueue('high');
        $this->tokenName = $token->name;
        $this->expiresAt = $token->expires_at?->format('Y-m-d H:i:s') ?? '';
        $this->manageUrl = base_url().'/security/api-tokens';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('api_token_expiring');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_api_token_token_name_expires', ['token_name' => $this->tokenName, 'expires_at' => $this->expiresAt]));
        $mail->view('emails.api-token-expiring', [
            'tokenName' => $this->tokenName,
            'expiresAt' => $this->expiresAt,
            'manageUrl' => $this->manageUrl,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: '🔑 '.__('notifications.api_token_expiring_soon'),
            description: __('notifications.api_token_name_expires_on_date', ['name' => $this->tokenName, 'date' => $this->expiresAt])."\n\n**".__('notifications.action_required_2').'** '.__('notifications.rotate_this_token_before_it_expires'),
            color: DiscordMessage::warningColor(),
        );

        $message->addField(__('notifications.manage_tokens'), '['.__('notifications.open_api_tokens')."]({$this->manageUrl})");

        return $message;
    }

    public function toTelegram(): array
    {
        $message = __('notifications.coolify_api_token_name_expires_on', ['name' => $this->tokenName, 'date' => $this->expiresAt])."\n\n".__('notifications.action_required_2').' '.__('notifications.rotate_this_token_before_it_expires');

        return [
            'message' => $message,
            'buttons' => [
                [
                    'text' => __('notifications.manage_api_tokens'),
                    'url' => $this->manageUrl,
                ],
            ],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $message = __('notifications.api_token_name_expires_on_date_3', ['name' => $this->tokenName, 'date' => $this->expiresAt]).'<br/><br/>';
        $message .= '<b>'.__('notifications.action_required_2').'</b> '.__('notifications.rotate_this_token_before_it_expires');

        return new PushoverMessage(
            title: __('notifications.api_token_expiring_soon'),
            level: 'warning',
            message: $message,
            buttons: [
                [
                    'text' => __('notifications.manage_api_tokens'),
                    'url' => $this->manageUrl,
                ],
            ],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.api_token_expiring_soon'),
            level: 'warning',
            message: __('notifications.api_token_token_name_expires_on', ['token_name' => $this->tokenName, 'expires_at' => $this->expiresAt]),
            buttons: [
                [
                    'text' => 'Manage API tokens',
                    'url' => $this->manageUrl,
                ],
            ],
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.api_token_expiring_soon'),
            level: 'warning',
            message: __('notifications.api_token_token_name_expires_on', ['token_name' => $this->tokenName, 'expires_at' => $this->expiresAt]),
            buttons: [
                [
                    'text' => 'Manage API tokens',
                    'url' => $this->manageUrl,
                ],
            ],
        );
    }

    public function toSlack(): SlackMessage
    {
        $description = __('notifications.api_token_name_expires_on_date_2', ['name' => $this->tokenName, 'date' => $this->expiresAt])."\n\n";
        $description .= '*'.__('notifications.action_required_2').'* '.__('notifications.rotate_this_token_before_it_expires')."\n\n";
        $description .= __('notifications.manage_tokens_2')." {$this->manageUrl}";

        return new SlackMessage(
            title: '🔑 '.__('notifications.api_token_expiring_soon'),
            description: $description,
            color: SlackMessage::warningColor(),
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => "API token '{$this->tokenName}' expires on {$this->expiresAt}. Rotate this token before it expires to avoid API outages.",
            'event' => 'api_token_expiring',
            'token_name' => $this->tokenName,
            'expires_at' => $this->expiresAt,
            'url' => $this->manageUrl,
        ];
    }
}
