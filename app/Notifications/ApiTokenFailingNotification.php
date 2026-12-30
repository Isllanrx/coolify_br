<?php

namespace App\Notifications;

use App\Models\PersonalAccessToken;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Notifications\Messages\MailMessage;

class ApiTokenFailingNotification extends CustomEmailNotification
{
    protected string $tokenName;

    protected string $manageUrl;

    public function __construct(
        PersonalAccessToken $token,
        protected int $failedRequests,
        protected string $lastRequest,
    ) {
        $this->onQueue('high');
        $this->tokenName = $token->name;
        $this->manageUrl = base_url().'/security/api-tokens';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('api_token_failing');
    }

    private function summary(): string
    {
        return __('API token \':p1\' sent :p2 failed requests in one minute. Coolify now answers its requests with 429 (Too Many Requests) until the failures stop.', ['p1' => $this->tokenName, 'p2' => $this->failedRequests]);
    }

    private function action(): string
    {
        return __('Find the client that uses this token and fix its requests, give the token the permissions it needs, or revoke the token.');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_api_token_token_name_sends', ['token_name' => $this->tokenName]));
        $mail->view('emails.api-token-failing', [
            'summary' => $this->summary(),
            'action' => $this->action(),
            'lastRequest' => $this->lastRequest,
            'manageUrl' => $this->manageUrl,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: __('notifications.api_token_sends_many_failed_requests_2'),
            description: __('notifications.summary_action_required_action', ['summary' => $this->summary(), 'action' => $this->action()]),
            color: DiscordMessage::warningColor(),
        );

        $message->addField(__('notifications.last_failed_request'), $this->lastRequest);
        $message->addField(__('notifications.manage_tokens'), "[Open API Tokens]({$this->manageUrl})");

        return $message;
    }

    public function toTelegram(): array
    {
        return [
            'message' => __("Coolify: :p1\n\nLast failed request: :p2\n\nAction Required: :p3", ['p1' => $this->summary(), 'p2' => $this->lastRequest, 'p3' => $this->action()]),
            'buttons' => [
                [
                    'text' => 'Manage API tokens',
                    'url' => $this->manageUrl,
                ],
            ],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $message = e($this->summary()).'<br/><br/>';
        $message .= __('Last failed request: ').e($this->lastRequest).'<br/><br/>';
        $message .= '<b>Action Required:</b> '.e($this->action());

        return new PushoverMessage(
            title: __('notifications.api_token_sends_many_failed_requests'),
            level: 'warning',
            message: $message,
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
        $description = $this->summary()."\n\n";
        $description .= __("Last failed request: :p1\n\n", ['p1' => $this->lastRequest]);
        $description .= '*Action Required:* '.$this->action()."\n\n";
        $description .= __('Manage tokens: :p1', ['p1' => $this->manageUrl]);

        return new SlackMessage(
            title: __('notifications.api_token_sends_many_failed_requests_2'),
            description: $description,
            color: SlackMessage::warningColor(),
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => $this->summary(),
            'event' => 'api_token_failing',
            'token_name' => $this->tokenName,
            'failed_requests' => $this->failedRequests,
            'last_request' => $this->lastRequest,
            'url' => $this->manageUrl,
        ];
    }
}
