<?php

namespace App\Notifications;

use App\Notifications\Channels\DiscordChannel;
use App\Notifications\Channels\EmailChannel;
use App\Notifications\Channels\GotifyChannel;
use App\Notifications\Channels\NtfyChannel;
use App\Notifications\Channels\PushoverChannel;
use App\Notifications\Channels\SlackChannel;
use App\Notifications\Channels\TelegramChannel;
use App\Notifications\Channels\WebhookChannel;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Queue\Middleware\RateLimited;

class Test extends Notification implements ShouldQueue
{
    use Queueable;

    public $tries = 5;

    public bool $isTestNotification = true;

    public function __construct(public ?string $emails = null, public ?string $channel = null, public ?bool $ping = false)
    {
        $this->onQueue('high');
    }

    public function via(object $notifiable): array
    {
        if ($this->channel) {
            $channels = match ($this->channel) {
                'email' => [EmailChannel::class],
                'discord' => [DiscordChannel::class],
                'telegram' => [TelegramChannel::class],
                'slack' => [SlackChannel::class],
                'pushover' => [PushoverChannel::class],
                'ntfy' => [NtfyChannel::class],
                'gotify' => [GotifyChannel::class],
                'webhook' => [WebhookChannel::class],
                default => [],
            };
        } else {
            $channels = $notifiable->getEnabledChannels('test');
        }

        return $channels;
    }

    public function middleware(object $notifiable, string $channel)
    {
        return match ($channel) {
            EmailChannel::class => [new RateLimited('email')],
            default => [],
        };
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_test_email'));
        $mail->view('emails.test');

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: ':white_check_mark: '.__('notifications.test_success'),
            description: __('notifications.this_is_a_test_discord_notification').' :cross_mark: :warning: :information_source:',
            color: DiscordMessage::successColor(),
            isCritical: $this->ping,
        );

        $message->addField(name: __('common.dashboard'), value: '['.__('common.link').']('.base_url().')', inline: true);

        return $message;
    }

    public function toTelegram(): array
    {
        return [
            'message' => __('notifications.coolify_this_is_a_test_telegram'),
            'buttons' => [
                [
                    'text' => __('notifications.go_to_your_dashboard'),
                    'url' => isDev() ? 'https://staging-but-dev.coolify.io' : base_url(),
                ],
            ],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.test_pushover_notification'),
            message: __('notifications.this_is_a_test_pushover_notification'),
            buttons: [
                [
                    'text' => __('notifications.go_to_your_dashboard'),
                    'url' => base_url(),
                ],
            ],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.test_ntfy_notification'),
            message: __('notifications.this_is_a_test_ntfy_notification'),
            buttons: [
                [
                    'text' => 'Go to your dashboard',
                    'url' => base_url(),
                ],
            ],
            level: 'info',
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.test_gotify_notification'),
            message: __('notifications.this_is_a_test_gotify_notification'),
            buttons: [
                [
                    'text' => 'Go to your dashboard',
                    'url' => base_url(),
                ],
            ],
            level: 'info',
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: __('notifications.test_slack_notification'),
            description: __('notifications.this_is_a_test_slack_notification')
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => true,
            'message' => 'This is a test webhook notification from Coolify.',
            'event' => 'test',
            'url' => base_url(),
        ];
    }
}
