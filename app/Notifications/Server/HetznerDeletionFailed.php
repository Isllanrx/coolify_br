<?php

namespace App\Notifications\Server;

use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class HetznerDeletionFailed extends CustomEmailNotification
{
    public function __construct(public int $hetznerServerId, public int $teamId, public string $errorMessage)
    {
        $this->onQueue('high');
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
        return $notifiable->getEnabledChannels('hetzner_deletion_failure');
    }

    public function toMail(): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_action_required_failed_to_delete_hetzner', ['id' => $this->hetznerServerId]));
        $mail->view('emails.hetzner-deletion-failed', [
            'hetznerServerId' => $this->hetznerServerId,
            'errorMessage' => $this->errorMessage,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        return new DiscordMessage(
            title: ':cross_mark: '.__('notifications.coolify_action_required_failed_to_delete'),
            description: __('common.failed_to_delete_hetzner_server_id', ['id' => $this->hetznerServerId])."\n\n**".__('common.error_2').'** '.$this->errorMessage."\n\n".
                __('notifications.the_server_has_been_removed_from_coolify'),
            color: DiscordMessage::errorColor(),
        );
    }

    public function toTelegram(): array
    {
        return [
            'message' => __('notifications.coolify_action_required_failed_to_delete_hetzner_server', ['id' => $this->hetznerServerId])."\n\n".__('common.error_2').' '.$this->errorMessage."\n\n".
                __('notifications.the_server_has_been_removed_from_coolify'),
        ];
    }

    public function toPushover(): PushoverMessage
    {
        return new PushoverMessage(
            title: __('notifications.hetzner_server_deletion_failed'),
            level: 'error',
            message: __('notifications.failed_to_delete_hetzner_server_id', ['id' => $this->hetznerServerId])."\n\n".__('common.error_2').' '.$this->errorMessage."\n\n".
            __('notifications.the_server_has_been_removed_from'),
        );
    }

    public function toNtfy(): NtfyMessage
    {
        return new NtfyMessage(
            title: __('notifications.hetzner_server_deletion_failed'),
            level: 'error',
            message: __('notifications.failed_to_delete_hetzner_server_hetzner', ['hetzner_server_id' => $this->hetznerServerId, 'error_message' => $this->errorMessage]),
        );
    }

    public function toGotify(): GotifyMessage
    {
        return new GotifyMessage(
            title: __('notifications.hetzner_server_deletion_failed'),
            level: 'error',
            message: __('notifications.failed_to_delete_hetzner_server_hetzner', ['hetzner_server_id' => $this->hetznerServerId, 'error_message' => $this->errorMessage]),
        );
    }

    public function toSlack(): SlackMessage
    {
        return new SlackMessage(
            title: __('notifications.coolify_action_required_hetzner_server_deletion'),
            description: __('common.failed_to_delete_hetzner_server_id', ['id' => $this->hetznerServerId])."\n\n".__('common.error_2').' '.$this->errorMessage."\n\n".
            __('notifications.the_server_has_been_removed_from_coolify'),
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        return [
            'success' => false,
            'message' => "[ACTION REQUIRED] Failed to delete Hetzner server #{$this->hetznerServerId} from Hetzner Cloud. The server has been removed from Coolify, but may still exist in your Hetzner Cloud account.",
            'event' => 'hetzner_deletion_failed',
            'hetzner_server_id' => $this->hetznerServerId,
            'error' => $this->errorMessage,
            'url' => base_url().'/servers',
        ];
    }
}
