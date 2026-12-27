<?php

namespace App\Notifications\Server;

use App\Actions\Server\ConfigureAutomaticSecurityUpdates;
use App\Models\Server;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\GotifyMessage;
use App\Notifications\Dto\NtfyMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Support\Collection;

class ServerPatchCheck extends CustomEmailNotification
{
    public string $serverUrl;

    public function __construct(public Server $server, public array $patchData)
    {
        $this->onQueue('high');
        $this->serverUrl = base_url().'/server/'.$this->server->uuid.'/security/patches';
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->server;
    }

    /**
     * The patch report is shown only to admins on the server security pages and in the API.
     */
    public function mailAbility(): string
    {
        return 'viewSecurity';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('server_patch');
    }

    public function toMail($notifiable = null): MailMessage
    {
        $mail = new MailMessage;

        // Handle error case
        if (isset($this->patchData['error'])) {
            $mail->subject(__('notifications.coolify_error_failed_to_check_patches', ['name' => $this->server->name]));
            $mail->view('emails.server-patches-error', [
                'name' => $this->server->name,
                'error' => $this->patchData['error'],
                'osId' => $this->patchData['osId'] ?? 'unknown',
                'package_manager' => $this->patchData['package_manager'] ?? 'unknown',
                'server_url' => $this->serverUrl,
            ]);

            return $mail;
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $securityUpdates = $this->patchData['security_updates'] ?? null;
        $securitySuffix = $securityUpdates === null ? '' : " ({$securityUpdates} security)";
        $mail->subject(__('notifications.coolify_action_required_total_updates_server', ['total_updates' => $totalUpdates, 'name' => $this->server->name, 'security_suffix' => $securitySuffix]));
        $mail->view('emails.server-patches', [
            'name' => $this->server->name,
            'total_updates' => $totalUpdates,
            'updates' => $this->patchData['updates'] ?? [],
            'security_updates' => $securityUpdates,
            'automatic_security_updates_time' => $this->automaticSecurityUpdatesTime(),
            'reboot_required' => $this->patchData['reboot_required'] ?? null,
            'osId' => $this->patchData['osId'] ?? 'unknown',
            'package_manager' => $this->patchData['package_manager'] ?? 'unknown',
            'server_url' => $this->serverUrl,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $description = '**'.__('notifications.failed_to_check_for_updates').'** '.__('notifications.on_server_name', ['name' => $this->server->name])."\n\n";
            $description .= '**'.__('notifications.error_details')."**\n";
            $description .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
            $description .= '• '.__('notifications.package_manager')." {$packageManager}\n";
            $description .= '• '.__('common.error_2')." {$error}\n\n";
            $description .= '['.__('notifications.manage_server')."]($this->serverUrl)";

            return new DiscordMessage(
                title: ':x: '.__('notifications.coolify_error_failed_to_check_patches', ['name' => $this->server->name]),
                description: $description,
                color: DiscordMessage::errorColor(),
            );
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $description = '**'.__('notifications.total_package_updates', ['total' => $totalUpdates]).'** '.__('notifications.available_for_server_name', ['name' => $this->server->name])."\n\n";
        $description .= '**'.__('notifications.summary_2')."**\n";
        $description .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
        $description .= '• '.__('notifications.package_manager')." {$packageManager}\n";
        $description .= "• Total Updates: {$totalUpdates}\n".$this->updateBreakdown()."\n";

        // Show first few packages
        if (count($updates) > 0) {
            $description .= '**'.__('notifications.sample_updates')."**\n";
            $sampleUpdates = array_slice($updates, 0, 5);
            foreach ($sampleUpdates as $update) {
                $description .= "• {$update['package']}: {$update['current_version']} → {$update['new_version']}\n";
            }
            if (count($updates) > 5) {
                $description .= '• '.__('notifications.and_count_more_packages', ['count' => count($updates) - 5])."\n";
            }

            // Check for critical packages
            $criticalPackages = $this->criticalPackages();

            if ($criticalPackages->count() > 0) {
                $description .= "\n **".__('notifications.critical_packages_detected').'** ('.__('notifications.count_packages_may_require_restarts', ['count' => $criticalPackages->count()]).')';
            }
            $description .= "\n [".__('notifications.manage_server_patches')."]($this->serverUrl)";
        }

        return new DiscordMessage(
            title: ':warning: '.__('notifications.coolify_action_required_server_patches_available_on', ['name' => $this->server->name]),
            description: $description,
            color: DiscordMessage::errorColor(),
        );

    }

    public function toTelegram(): array
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $message = '❌ '.__('notifications.coolify_error_failed_to_check_patches_on', ['name' => $this->server->name])."\n\n";
            $message .= '📊 '.__('notifications.error_details')."\n";
            $message .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
            $message .= '• '.__('notifications.package_manager')." {$packageManager}\n";
            $message .= '• '.__('common.error_2')." {$error}\n\n";

            return [
                'message' => $message,
                'buttons' => [
                    [
                        'text' => __('notifications.manage_server'),
                        'url' => $this->serverUrl,
                    ],
                ],
            ];
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $message = '🔧 '.__('notifications.coolify_action_required_total_server_patches', ['total' => $totalUpdates, 'name' => $this->server->name])."\n\n";
        $message .= '📊 '.__('notifications.summary_2')."\n";
        $message .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
        $message .= '• '.__('notifications.package_manager')." {$packageManager}\n";
        $message .= "• Total Updates: {$totalUpdates}\n".$this->updateBreakdown()."\n";

        if (count($updates) > 0) {
            $message .= '📦 '.__('notifications.sample_updates')."\n";
            $sampleUpdates = array_slice($updates, 0, 5);
            foreach ($sampleUpdates as $update) {
                $message .= "• {$update['package']}: {$update['current_version']} → {$update['new_version']}\n";
            }
            if (count($updates) > 5) {
                $message .= '• '.__('notifications.and_count_more_packages', ['count' => count($updates) - 5])."\n";
            }

            // Check for critical packages
            $criticalPackages = $this->criticalPackages();

            if ($criticalPackages->count() > 0) {
                $message .= "\n⚠️ ".__('notifications.critical_packages_detected_count_packages_may', ['count' => $criticalPackages->count()])."\n";
                foreach ($criticalPackages->take(3) as $package) {
                    $message .= "• {$package['package']}: {$package['current_version']} → {$package['new_version']}\n";
                }
                if ($criticalPackages->count() > 3) {
                    $message .= '• '.__('notifications.and_count_more_critical_packages', ['count' => $criticalPackages->count() - 3])."\n";
                }
            }
        }

        return [
            'message' => $message,
            'buttons' => [
                [
                    'text' => __('notifications.manage_server_patches'),
                    'url' => $this->serverUrl,
                ],
            ],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $message = __('notifications.failed_to_check_patches_on_name', ['name' => $this->server->name])."\n\n";
            $message .= __('notifications.error_details')."\n";
            $message .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
            $message .= '• '.__('notifications.package_manager')." {$packageManager}\n";
            $message .= '• '.__('common.error_2')." {$error}\n\n";

            return new PushoverMessage(
                title: __('notifications.server_patch_check_failed'),
                level: 'error',
                message: $message,
                buttons: [
                    [
                        'text' => __('notifications.manage_server'),
                        'url' => $this->serverUrl,
                    ],
                ],
            );
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $message = __('notifications.total_server_patches_available_on_name', ['total' => $totalUpdates, 'name' => $this->server->name])."\n\n";
        $message .= __('notifications.summary_2')."\n";
        $message .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
        $message .= '• '.__('notifications.package_manager')." {$packageManager}\n";
        $message .= "• Total Updates: {$totalUpdates}\n".$this->updateBreakdown()."\n";

        if (count($updates) > 0) {
            $message .= __('notifications.sample_updates')."\n";
            $sampleUpdates = array_slice($updates, 0, 3);
            foreach ($sampleUpdates as $update) {
                $message .= "• {$update['package']}: {$update['current_version']} → {$update['new_version']}\n";
            }
            if (count($updates) > 3) {
                $message .= '• '.__('notifications.and_count_more_packages', ['count' => count($updates) - 3])."\n";
            }

            // Check for critical packages
            $criticalPackages = $this->criticalPackages();

            if ($criticalPackages->count() > 0) {
                $message .= "\n".__('notifications.critical_packages_detected_count_may_require', ['count' => $criticalPackages->count()]);
            }
        }

        return new PushoverMessage(
            title: __('notifications.server_patches_available'),
            level: 'error',
            message: $message,
            buttons: [
                [
                    'text' => __('notifications.manage_server_patches'),
                    'url' => $this->serverUrl,
                ],
            ],
        );
    }

    public function toNtfy(): NtfyMessage
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $message = "[ERROR] Failed to check patches on {$this->server->name}!\n\n";
            $message .= "Error Details:\n";
            $message .= '- OS: '.ucfirst($osId)."\n";
            $message .= "- Package Manager: {$packageManager}\n";
            $message .= "- Error: {$error}\n\n";

            return new NtfyMessage(
                title: __('notifications.server_patch_check_failed'),
                message: $message,
                buttons: [
                    [
                        'text' => 'Manage Server',
                        'url' => $this->serverUrl,
                    ],
                ],
                level: 'error',
            );
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $message = "[ACTION REQUIRED] {$totalUpdates} server patches available on {$this->server->name}!\n\n";
        $message .= "Summary:\n";
        $message .= '- OS: '.ucfirst($osId)."\n";
        $message .= "- Package Manager: {$packageManager}\n";
        $message .= "- Total Updates: {$totalUpdates}\n\n";

        if (count($updates) > 0) {
            $message .= "Sample Updates:\n";
            $sampleUpdates = array_slice($updates, 0, 3);
            foreach ($sampleUpdates as $update) {
                $message .= "- {$update['package']}: {$update['current_version']} -> {$update['new_version']}\n";
            }
            if (count($updates) > 3) {
                $message .= '- ... and '.(count($updates) - 3)." more packages\n";
            }

            // Check for critical packages
            $criticalPackages = collect($updates)->filter(function ($update) {
                return str_contains(strtolower($update['package']), 'docker') ||
                    str_contains(strtolower($update['package']), 'kernel') ||
                    str_contains(strtolower($update['package']), 'openssh') ||
                    str_contains(strtolower($update['package']), 'ssl');
            });

            if ($criticalPackages->count() > 0) {
                $message .= "\nCritical packages detected: {$criticalPackages->count()} may require restarts";
            }
        }

        return new NtfyMessage(
            title: __('notifications.server_patches_available'),
            message: $message,
            buttons: [
                [
                    'text' => 'Manage Server Patches',
                    'url' => $this->serverUrl,
                ],
            ],
            level: 'info',
        );
    }

    public function toGotify(): GotifyMessage
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $message = "[ERROR] Failed to check patches on {$this->server->name}!\n\n";
            $message .= "Error Details:\n";
            $message .= '- OS: '.ucfirst($osId)."\n";
            $message .= "- Package Manager: {$packageManager}\n";
            $message .= "- Error: {$error}\n\n";

            return new GotifyMessage(
                title: __('notifications.server_patch_check_failed'),
                message: $message,
                buttons: [
                    [
                        'text' => 'Manage Server',
                        'url' => $this->serverUrl,
                    ],
                ],
                level: 'error',
            );
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $message = "[ACTION REQUIRED] {$totalUpdates} server patches available on {$this->server->name}!\n\n";
        $message .= "Summary:\n";
        $message .= '- OS: '.ucfirst($osId)."\n";
        $message .= "- Package Manager: {$packageManager}\n";
        $message .= "- Total Updates: {$totalUpdates}\n\n";

        if (count($updates) > 0) {
            $message .= "Sample Updates:\n";
            $sampleUpdates = array_slice($updates, 0, 3);
            foreach ($sampleUpdates as $update) {
                $message .= "- {$update['package']}: {$update['current_version']} -> {$update['new_version']}\n";
            }
            if (count($updates) > 3) {
                $message .= '- ... and '.(count($updates) - 3)." more packages\n";
            }

            // Check for critical packages
            $criticalPackages = collect($updates)->filter(function ($update) {
                return str_contains(strtolower($update['package']), 'docker') ||
                    str_contains(strtolower($update['package']), 'kernel') ||
                    str_contains(strtolower($update['package']), 'openssh') ||
                    str_contains(strtolower($update['package']), 'ssl');
            });

            if ($criticalPackages->count() > 0) {
                $message .= "\nCritical packages detected: {$criticalPackages->count()} may require restarts";
            }
        }

        return new GotifyMessage(
            title: __('notifications.server_patches_available'),
            message: $message,
            buttons: [
                [
                    'text' => 'Manage Server Patches',
                    'url' => $this->serverUrl,
                ],
            ],
            level: 'info',
        );
    }

    public function toSlack(): SlackMessage
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            $osId = $this->patchData['osId'] ?? 'unknown';
            $packageManager = $this->patchData['package_manager'] ?? 'unknown';
            $error = $this->patchData['error'];

            $description = __('notifications.failed_to_check_patches_on_name_2', ['name' => $this->server->name])."\n\n";
            $description .= '*'.__('notifications.error_details')."*\n";
            $description .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
            $description .= '• '.__('notifications.package_manager')." {$packageManager}\n";
            $description .= '• '.__('common.error_2')." `{$error}`\n\n";
            $description .= "\n:link: <{$this->serverUrl}|".__('notifications.manage_server').'>';

            return new SlackMessage(
                title: __('notifications.coolify_error_server_patch_check_failed'),
                description: $description,
                color: SlackMessage::errorColor()
            );
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];
        $osId = $this->patchData['osId'] ?? 'unknown';
        $packageManager = $this->patchData['package_manager'] ?? 'unknown';

        $description = "{$totalUpdates} server patches available on '{$this->server->name}'!\n\n";
        $description .= '*'.__('notifications.summary_2')."*\n";
        $description .= '• '.__('notifications.os').' '.ucfirst($osId)."\n";
        $description .= '• '.__('notifications.package_manager')." {$packageManager}\n";
        $description .= "• Total Updates: {$totalUpdates}\n".$this->updateBreakdown()."\n";

        if (count($updates) > 0) {
            $description .= '*'.__('notifications.sample_updates')."*\n";
            $sampleUpdates = array_slice($updates, 0, 5);
            foreach ($sampleUpdates as $update) {
                $description .= "• `{$update['package']}`: {$update['current_version']} → {$update['new_version']}\n";
            }
            if (count($updates) > 5) {
                $description .= '• '.__('notifications.and_count_more_packages', ['count' => count($updates) - 5])."\n";
            }

            // Check for critical packages
            $criticalPackages = $this->criticalPackages();

            if ($criticalPackages->count() > 0) {
                $description .= "\n:warning: *".__('notifications.critical_packages_detected_2').'* '.__('notifications.count_packages_may_require_restarts', ['count' => $criticalPackages->count()])."\n";
                foreach ($criticalPackages->take(3) as $package) {
                    $description .= "• `{$package['package']}`: {$package['current_version']} → {$package['new_version']}\n";
                }
                if ($criticalPackages->count() > 3) {
                    $description .= '• '.__('notifications.and_count_more_critical_packages', ['count' => $criticalPackages->count() - 3])."\n";
                }
            }
        }

        $description .= "\n:link: <{$this->serverUrl}|".__('notifications.manage_server_patches').'>';

        return new SlackMessage(
            title: __('notifications.coolify_action_required_server_patches_available'),
            description: $description,
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        // Handle error case
        if (isset($this->patchData['error'])) {
            return [
                'success' => false,
                'message' => 'Failed to check patches',
                'event' => 'server_patch_check_error',
                'server_name' => $this->server->name,
                'server_uuid' => $this->server->uuid,
                'os_id' => $this->patchData['osId'] ?? 'unknown',
                'package_manager' => $this->patchData['package_manager'] ?? 'unknown',
                'error' => $this->patchData['error'],
                'url' => $this->serverUrl,
            ];
        }

        $totalUpdates = $this->patchData['total_updates'] ?? 0;
        $updates = $this->patchData['updates'] ?? [];

        // Check for critical packages
        $criticalPackages = $this->criticalPackages();

        return [
            'success' => false,
            'message' => 'Server patches available',
            'event' => 'server_patch_check',
            'server_name' => $this->server->name,
            'server_uuid' => $this->server->uuid,
            'total_updates' => $totalUpdates,
            'os_id' => $this->patchData['osId'] ?? 'unknown',
            'package_manager' => $this->patchData['package_manager'] ?? 'unknown',
            'updates' => $updates,
            'critical_packages_count' => $criticalPackages->count(),
            'security_updates' => $this->patchData['security_updates'] ?? null,
            'automatic_security_updates' => $this->automaticSecurityUpdatesTime() !== null,
            'reboot_required' => $this->patchData['reboot_required'] ?? null,
            'url' => $this->serverUrl,
        ];
    }

    /**
     * The daily time of the automatic security updates, or null when they are off or not supported on the server.
     */
    private function automaticSecurityUpdatesTime(): ?string
    {
        $settings = $this->server->settings;
        if (! $settings?->is_auto_security_updates_enabled || ! ConfigureAutomaticSecurityUpdates::supportFor($this->patchData['package_manager'] ?? null)) {
            return null;
        }

        return (string) $settings->auto_security_updates_time;
    }

    /**
     * Summary lines with the security and the other updates, and what the automatic security updates install.
     */
    private function updateBreakdown(): string
    {
        $securityUpdates = $this->patchData['security_updates'] ?? null;
        if ($securityUpdates === null) {
            return '';
        }
        $otherUpdates = max(0, ($this->patchData['total_updates'] ?? 0) - $securityUpdates);
        $lines = "• Security Updates: {$securityUpdates}\n• Other Updates: {$otherUpdates}\n";
        if (($time = $this->automaticSecurityUpdatesTime()) !== null) {
            $lines .= "• Automatic security updates are configured to install security updates every day at {$time} (server time). Other updates are not installed automatically.\n";
        }

        return $lines;
    }

    /**
     * Updates that can restart Docker or core services, or need a reboot (see CheckUpdates::RISKY_PACKAGES).
     */
    private function criticalPackages(): Collection
    {
        return collect($this->patchData['updates'] ?? [])->filter(fn (array $update) => filled($update['risk'] ?? null))->values();
    }
}
