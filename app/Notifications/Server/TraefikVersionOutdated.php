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
use Illuminate\Support\Collection;

class TraefikVersionOutdated extends CustomEmailNotification
{
    public function __construct(public Collection $servers)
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
        return $notifiable->getEnabledChannels('traefik_outdated');
    }

    private function formatVersion(string $version): string
    {
        // Add 'v' prefix if not present for consistent display
        return str_starts_with($version, 'v') ? $version : "v{$version}";
    }

    private function getUpgradeTarget(array $info): string
    {
        // For minor upgrades, use the upgrade_target field (e.g., "v3.6")
        if (($info['type'] ?? 'patch_update') === 'minor_upgrade' && isset($info['upgrade_target'])) {
            return $this->formatVersion($info['upgrade_target']);
        }

        // For patch updates, show the full version
        return $this->formatVersion($info['latest'] ?? 'unknown');
    }

    public function toMail($notifiable = null): MailMessage
    {
        $mail = new MailMessage;
        $count = $this->servers->count();

        // Transform servers to include URLs
        $serversWithUrls = $this->servers->map(function ($server) {
            return [
                'name' => $server->name,
                'uuid' => $server->uuid,
                'url' => base_url().'/server/'.$server->uuid.'/proxy',
                'outdatedInfo' => $server->outdatedInfo ?? [],
            ];
        });

        $mail->subject(__('notifications.coolify_traefik_proxy_outdated_on_count', ['count' => $count]));
        $mail->view('emails.traefik-version-outdated', [
            'servers' => $serversWithUrls,
            'count' => $count,
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $description = '**'.__('notifications.count_server_s', ['count' => $count]).'** '.__('notifications.running_outdated_traefik_proxy_update_recommended')."\n\n";
        $description .= '**'.__('notifications.affected_servers')."**\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $description .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
                $description .= '  ↳ '.__('notifications.also_available_branch_latest_patch_branchlatest', ['branch' => $newerBranchTarget, 'branchLatest' => $newerBranchLatest])."\n";
            } elseif ($isPatch) {
                $description .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
            } else {
                $description .= __('notifications.name_current_latest_patch_latest_target', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget, 'latest' => $latest])."\n";
            }
        }

        $description .= "\n⚠️ ".__('notifications.it_is_recommended_to_test_before');

        if ($hasUpgrades) {
            $description .= "\n\n📖 **".__('notifications.for_minor_version_upgrades').'**: '.__('notifications.read_the_traefik_changelog_before_upgrading');
        }

        return new DiscordMessage(
            title: ':warning: '.__('notifications.coolify_traefik_proxy_outdated'),
            description: $description,
            color: DiscordMessage::warningColor(),
        );
    }

    public function toTelegram(): array
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $message = '⚠️ '.__('notifications.coolify_traefik_proxy_outdated_on_count_server', ['count' => $count])."\n\n";
        $message .= __('notifications.update_recommended_for_security_and_features')."\n";
        $message .= '📊 '.__('notifications.affected_servers')."\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $message .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
                $message .= '  ↳ '.__('notifications.also_available_branch_latest_patch_branchlatest', ['branch' => $newerBranchTarget, 'branchLatest' => $newerBranchLatest])."\n";
            } elseif ($isPatch) {
                $message .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
            } else {
                $message .= __('notifications.name_current_latest_patch_latest_target', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget, 'latest' => $latest])."\n";
            }
        }

        $message .= "\n⚠️ ".__('notifications.it_is_recommended_to_test_before');

        if ($hasUpgrades) {
            $message .= "\n\n📖 ".__('notifications.for_minor_version_upgrades_read_the');
        }

        return [
            'message' => $message,
            'buttons' => [],
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $message = __('notifications.traefik_proxy_outdated_on_count_server', ['count' => $count])."\n";
        $message .= __('notifications.affected_servers')."\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $message .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
                $message .= '  '.__('notifications.also_branch_latest_branchlatest_new_minor', ['branch' => $newerBranchTarget, 'branchLatest' => $newerBranchLatest])."\n";
            } elseif ($isPatch) {
                $message .= __('notifications.name_current_target_patch_update_available', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
            } else {
                $message .= __('notifications.name_current_latest_patch_latest_target', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget, 'latest' => $latest])."\n";
            }
        }

        $message .= "\n".__('notifications.it_is_recommended_to_test_before');

        if ($hasUpgrades) {
            $message .= "\n\n".__('notifications.for_minor_version_upgrades_read_the_traefik');
        }

        return new PushoverMessage(
            title: __('common.traefik_proxy_outdated'),
            level: 'warning',
            message: $message,
        );
    }

    public function toNtfy(): NtfyMessage
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $message = "Traefik proxy outdated on {$count} server(s)!\n";
        $message .= "Affected servers:\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $message .= "- {$server->name}: {$current} -> {$upgradeTarget} (patch update available)\n";
                $message .= "  Also: {$newerBranchTarget} (latest: {$newerBranchLatest}) - new minor version\n";
            } elseif ($isPatch) {
                $message .= "- {$server->name}: {$current} -> {$upgradeTarget} (patch update available)\n";
            } else {
                $message .= "- {$server->name}: {$current} (latest patch: {$latest}) -> {$upgradeTarget} (new minor version available)\n";
            }
        }

        $message .= "\nIt is recommended to test before switching the production version.";

        if ($hasUpgrades) {
            $message .= "\n\nFor minor version upgrades: Read the Traefik changelog before upgrading.";
        }

        return new NtfyMessage(
            title: __('common.traefik_proxy_outdated'),
            message: $message,
            level: 'warning',
        );
    }

    public function toGotify(): GotifyMessage
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $message = "Traefik proxy outdated on {$count} server(s)!\n";
        $message .= "Affected servers:\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $message .= "- {$server->name}: {$current} -> {$upgradeTarget} (patch update available)\n";
                $message .= "  Also: {$newerBranchTarget} (latest: {$newerBranchLatest}) - new minor version\n";
            } elseif ($isPatch) {
                $message .= "- {$server->name}: {$current} -> {$upgradeTarget} (patch update available)\n";
            } else {
                $message .= "- {$server->name}: {$current} (latest patch: {$latest}) -> {$upgradeTarget} (new minor version available)\n";
            }
        }

        $message .= "\nIt is recommended to test before switching the production version.";

        if ($hasUpgrades) {
            $message .= "\n\nFor minor version upgrades: Read the Traefik changelog before upgrading.";
        }

        return new GotifyMessage(
            title: __('common.traefik_proxy_outdated'),
            message: $message,
            level: 'warning',
        );
    }

    public function toSlack(): SlackMessage
    {
        $count = $this->servers->count();
        $hasUpgrades = $this->servers->contains(fn ($s) => ($s->outdatedInfo['type'] ?? 'patch_update') === 'minor_upgrade' ||
            isset($s->outdatedInfo['newer_branch_target'])
        );

        $description = __('notifications.traefik_proxy_outdated_on_count_server', ['count' => $count])."\n";
        $description .= '*'.__('notifications.affected_servers')."*\n";

        foreach ($this->servers as $server) {
            $info = $server->outdatedInfo ?? [];
            $current = $this->formatVersion($info['current'] ?? 'unknown');
            $latest = $this->formatVersion($info['latest'] ?? 'unknown');
            $upgradeTarget = $this->getUpgradeTarget($info);
            $isPatch = ($info['type'] ?? 'patch_update') === 'patch_update';
            $hasNewerBranch = isset($info['newer_branch_target']);

            if ($isPatch && $hasNewerBranch) {
                $newerBranchTarget = $info['newer_branch_target'];
                $newerBranchLatest = $this->formatVersion($info['newer_branch_latest']);
                $description .= __('notifications.name_current_target_patch_update_available_2', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
                $description .= '  ↳ '.__('notifications.also_available_branch_latest_patch_branchlatest', ['branch' => $newerBranchTarget, 'branchLatest' => $newerBranchLatest])."\n";
            } elseif ($isPatch) {
                $description .= __('notifications.name_current_target_patch_update_available_2', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget])."\n";
            } else {
                $description .= __('notifications.name_current_latest_patch_latest_target_new', ['name' => $server->name, 'current' => $current, 'target' => $upgradeTarget, 'latest' => $latest])."\n";
            }
        }

        $description .= "\n:warning: ".__('notifications.it_is_recommended_to_test_before');

        if ($hasUpgrades) {
            $description .= "\n\n:book: ".__('notifications.for_minor_version_upgrades_read_the');
        }

        return new SlackMessage(
            title: __('notifications.coolify_traefik_proxy_outdated'),
            description: $description,
            color: SlackMessage::warningColor()
        );
    }

    public function toWebhook(): array
    {
        $servers = $this->servers->map(function ($server) {
            $info = $server->outdatedInfo ?? [];

            $webhookData = [
                'name' => $server->name,
                'uuid' => $server->uuid,
                'current_version' => $info['current'] ?? 'unknown',
                'latest_version' => $info['latest'] ?? 'unknown',
                'update_type' => $info['type'] ?? 'patch_update',
            ];

            // For minor upgrades, include the upgrade target (e.g., "v3.6")
            if (($info['type'] ?? 'patch_update') === 'minor_upgrade' && isset($info['upgrade_target'])) {
                $webhookData['upgrade_target'] = $info['upgrade_target'];
            }

            // Include newer branch info if available
            if (isset($info['newer_branch_target'])) {
                $webhookData['newer_branch_target'] = $info['newer_branch_target'];
                $webhookData['newer_branch_latest'] = $info['newer_branch_latest'];
            }

            return $webhookData;
        })->toArray();

        return [
            'success' => false,
            'message' => 'Traefik proxy outdated',
            'event' => 'traefik_version_outdated',
            'affected_servers_count' => $this->servers->count(),
            'servers' => $servers,
        ];
    }
}
