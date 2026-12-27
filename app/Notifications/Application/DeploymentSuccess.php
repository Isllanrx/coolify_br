<?php

namespace App\Notifications\Application;

use App\Models\Application;
use App\Models\ApplicationDeploymentQueue;
use App\Models\ApplicationPreview;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use App\Traits\IncludesDeploymentCommitDetails;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

class DeploymentSuccess extends CustomEmailNotification
{
    use IncludesDeploymentCommitDetails;

    public Application $application;

    public ?ApplicationPreview $preview = null;

    public string $deployment_uuid;

    public string $application_name;

    public string $project_uuid;

    public string $environment_uuid;

    public string $environment_name;

    public ?string $deployment_url = null;

    public ?string $fqdn;

    public function __construct(Application $application, string $deployment_uuid, ?ApplicationPreview $preview = null, ?ApplicationDeploymentQueue $deployment = null)
    {
        $this->onQueue('high');
        $this->application = $application;
        $this->deployment_uuid = $deployment_uuid;
        $this->preview = $preview;
        $this->application_name = data_get($application, 'name');
        $this->project_uuid = data_get($application, 'environment.project.uuid');
        $this->environment_uuid = data_get($application, 'environment.uuid');
        $this->environment_name = data_get($application, 'environment.name');
        $this->fqdn = $application->publicUrls()[0] ?? null;
        $this->deployment_url = base_url()."/project/{$this->project_uuid}/environment/{$this->environment_uuid}/application/{$this->application->uuid}/deployment/{$this->deployment_uuid}";
        $this->resolveDeploymentCommitDetails($application, $deployment, $preview);
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->application;
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('deployment_success');
    }

    public function toMail(?object $notifiable = null): MailMessage
    {
        $mail = new MailMessage;
        $pull_request_id = data_get($this->preview, 'pull_request_id', 0);
        $fqdn = $this->fqdn;
        if ($pull_request_id === 0) {
            $mail->subject(__('notifications.coolify_new_version_is_deployed_of', ['name' => $this->application_name]));
        } else {
            $fqdn = $this->preview->fqdn;
            $mail->subject(__('notifications.coolify_pull_request_id_of_name_deployed', ['id' => $pull_request_id, 'name' => $this->application_name]));
        }
        $mail->view('emails.application-deployment-success', [
            'commit' => $this->deploymentCommitDetailsForMail($notifiable),
            'name' => $this->application_name,
            'fqdn' => $fqdn,
            'deployment_url' => $this->deployment_url,
            'pull_request_id' => $pull_request_id,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        if ($this->preview) {
            $message = new DiscordMessage(
                title: ':white_check_mark: '.__('notifications.preview_deployment_successful'),
                description: __('notifications.pull_request_id', ['id' => $this->preview->pull_request_id]),
                color: DiscordMessage::successColor(),
            );

            if ($this->preview->fqdn) {
                $message->addField(__('common.application'), '['.__('common.link').']('.$this->preview->fqdn.')');
            }

            $message->addField(__('common.project'), data_get($this->application, 'environment.project.name'), true);
            $message->addField(__('common.environment'), $this->environment_name, true);
            $message->addField(__('common.name'), $this->application_name, true);
            $message->addField(__('common.deployment_logs_2'), '['.__('common.link').']('.$this->deployment_url.')');
        } else {
            if ($this->fqdn) {
                $description = '['.__('notifications.open_application_2').']('.$this->fqdn.')';
            } else {
                $description = '';
            }
            $message = new DiscordMessage(
                title: ':white_check_mark: '.__('notifications.new_version_successfully_deployed'),
                description: $description,
                color: DiscordMessage::successColor(),
            );
            $message->addField(__('common.project'), data_get($this->application, 'environment.project.name'), true);
            $message->addField(__('common.environment'), $this->environment_name, true);
            $message->addField(__('common.name'), $this->application_name, true);

            $message->addField(__('common.deployment_logs_2'), '['.__('common.link').']('.$this->deployment_url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        if ($this->preview) {
            $message = __('notifications.coolify_new_pr_id_version_successfully', ['id' => $this->preview->pull_request_id, 'name' => $this->application_name]);
            if ($this->preview->fqdn) {
                $buttons[] = [
                    'text' => __('notifications.open_application'),
                    'url' => $this->preview->fqdn,
                ];
            }
        } else {
            $message = '✅ '.__('notifications.new_version_successfully_deployed_of_name', ['name' => $this->application_name]);
            if ($this->fqdn) {
                $buttons[] = [
                    'text' => __('notifications.open_application'),
                    'url' => $this->fqdn,
                ];
            }
        }
        $buttons[] = [
            'text' => __('common.deployment_logs_2'),
            'url' => $this->deployment_url,
        ];

        return [
            'message' => $message,
            'buttons' => [
                ...$buttons,
            ],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        if ($this->preview) {
            $title = __('notifications.pull_request_id_successfully_deployed', ['id' => $this->preview->pull_request_id]);
            $message = __('notifications.new_pr_id_version_successfully_deployed', ['id' => $this->preview->pull_request_id, 'name' => $this->application_name]);
            if ($this->preview->fqdn) {
                $buttons[] = [
                    'text' => __('notifications.open_application'),
                    'url' => $this->preview->fqdn,
                ];
            }
        } else {
            $title = __('notifications.new_version_successfully_deployed');
            $message = __('notifications.new_version_successfully_deployed_of_name', ['name' => $this->application_name]);
            if ($this->fqdn) {
                $buttons[] = [
                    'text' => __('notifications.open_application'),
                    'url' => $this->fqdn,
                ];
            }
        }
        $buttons[] = [
            'text' => __('common.deployment_logs_2'),
            'url' => $this->deployment_url,
        ];

        return new PushoverMessage(
            title: $title,
            level: 'success',
            message: $message,
            buttons: [
                ...$buttons,
            ],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        if ($this->preview) {
            $title = "Pull request #{$this->preview->pull_request_id} successfully deployed";
            $message = 'New PR'.$this->preview->pull_request_id.' version successfully deployed of '.$this->application_name;
            if ($this->preview->fqdn) {
                $buttons[] = [
                    'text' => 'Open Application',
                    'url' => $this->preview->fqdn,
                ];
            }
        } else {
            $title = 'New version successfully deployed';
            $message = 'New version successfully deployed of '.$this->application_name;
            if ($this->fqdn) {
                $buttons[] = [
                    'text' => 'Open Application',
                    'url' => $this->fqdn,
                ];
            }
        }
        $buttons[] = [
            'text' => 'Deployment logs',
            'url' => $this->deployment_url,
        ];

        return new NtfyMessage(
            title: $title,
            message: $message,
            buttons: [
                ...$buttons,
            ],
            level: 'success',
        );
    }

    public function toGotify(): GotifyMessage
    {
        if ($this->preview) {
            $title = "Pull request #{$this->preview->pull_request_id} successfully deployed";
            $message = 'New PR'.$this->preview->pull_request_id.' version successfully deployed of '.$this->application_name;
            if ($this->preview->fqdn) {
                $buttons[] = [
                    'text' => 'Open Application',
                    'url' => $this->preview->fqdn,
                ];
            }
        } else {
            $title = 'New version successfully deployed';
            $message = 'New version successfully deployed of '.$this->application_name;
            if ($this->fqdn) {
                $buttons[] = [
                    'text' => 'Open Application',
                    'url' => $this->fqdn,
                ];
            }
        }
        $buttons[] = [
            'text' => 'Deployment logs',
            'url' => $this->deployment_url,
        ];

        return new GotifyMessage(
            title: $title,
            message: $message,
            buttons: [
                ...$buttons,
            ],
            level: 'success',
        );
    }

    public function toSlack(): SlackMessage
    {
        if ($this->preview) {
            $title = __('notifications.pull_request_id_successfully_deployed', ['id' => $this->preview->pull_request_id]);
            $description = __('notifications.new_version_successfully_deployed_for_name', ['name' => $this->application_name]);
            if ($this->preview->fqdn) {
                $description .= "\n".__('notifications.preview_url_url', ['url' => $this->preview->fqdn]);
            }
        } else {
            $title = __('notifications.new_version_successfully_deployed');
            $description = __('notifications.new_version_successfully_deployed_for_name', ['name' => $this->application_name]);
            if ($this->fqdn) {
                $description .= "\n".__('notifications.application_url_url', ['url' => $this->fqdn]);
            }
        }

        $description .= "\n\n*".__('notifications.project').'* '.data_get($this->application, 'environment.project.name');
        $description .= "\n*".__('notifications.environment').'* '.$this->environment_name;
        $description .= "\n*<{$this->deployment_url}|".__('common.deployment_logs').'>*';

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
            'message' => 'New version successfully deployed',
            'event' => 'deployment_success',
            'application_name' => $this->application_name,
            'application_uuid' => $this->application->uuid,
            'deployment_uuid' => $this->deployment_uuid,
            'deployment_url' => $this->deployment_url,
            'project' => data_get($this->application, 'environment.project.name'),
            'environment' => $this->environment_name,
        ];

        if ($this->preview) {
            $data['pull_request_id'] = $this->preview->pull_request_id;
            $data['preview_fqdn'] = $this->preview->fqdn;
        }

        if ($this->fqdn) {
            $data['fqdn'] = $this->fqdn;
        }

        return $data;
    }
}
