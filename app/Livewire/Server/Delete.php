<?php

namespace App\Livewire\Server;

use App\Actions\Server\AuthorizedKeys;
use App\Actions\Server\DeleteServer;
use App\Models\Server;
use App\Services\ServerTransfer\ServerTransferClaimer;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class Delete extends Component
{
    use AuthorizesRequests;

    public Server $server;

    public bool $delete_from_hetzner = false;

    public bool $delete_from_vultr = false;

    public bool $delete_from_digitalocean = false;

    public bool $delete_from_hostinger = false;

    public bool $force_delete_resources = false;

    public bool $remove_resources_from_server = true;

    public bool $remove_ssh_key = false;

    public function mount(string $server_uuid)
    {
        try {
            $this->server = Server::ownedByCurrentTeam()->whereUuid($server_uuid)->firstOrFail();
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function delete($password, $selectedActions = [])
    {
        if (! verifyPasswordConfirmation($password, $this)) {
            return __('common.the_provided_password_is_incorrect');
        }

        if (! empty($selectedActions)) {
            $this->delete_from_hetzner = in_array('delete_from_hetzner', $selectedActions);
            $this->delete_from_vultr = in_array('delete_from_vultr', $selectedActions);
            $this->delete_from_digitalocean = in_array('delete_from_digitalocean', $selectedActions);
            $this->delete_from_hostinger = in_array('delete_from_hostinger', $selectedActions);
            $this->force_delete_resources = in_array('force_delete_resources', $selectedActions);
            $this->remove_resources_from_server = in_array('remove_resources_from_server', $selectedActions);
            $this->remove_ssh_key = in_array('remove_ssh_key', $selectedActions);
        }
        // Another Coolify instance manages a transferred server. This instance deletes only its own records:
        // never the VM, and never the containers that the other instance runs.
        $isArchive = $this->server->isTransferredAway();
        if ($isArchive) {
            $this->delete_from_hetzner = false;
            $this->delete_from_vultr = false;
            $this->delete_from_digitalocean = false;
            $this->delete_from_hostinger = false;
            $this->force_delete_resources = true;
            $this->remove_resources_from_server = false;
            $this->remove_ssh_key = false;
        }
        try {
            $this->authorize('delete', $this->server);
            if ($this->server->is_coolify_host) {
                $this->dispatch('error', __('server.the_coolify_host_server_cannot_be'));

                return;
            }
            $resources = $this->server->primaryResources();
            if ($resources->isNotEmpty() && ! $this->force_delete_resources) {
                $this->dispatch('error', __('server.server_has_defined_resources_please_delete'));

                return;
            }

            if ($this->remove_ssh_key && ! $this->deletesCloudServer() && ! $this->removeSshKey()) {
                return;
            }

            if ($isArchive) {
                app(ServerTransferClaimer::class)->forgetDnsRecords($this->server);
            }
            // Applications that use the server only as an additional destination stay; they lose this server.
            // Another instance manages a transferred server, so the containers stay as they are there.
            $this->server->detachAdditionalApplications(stopContainers: $this->remove_resources_from_server);

            $this->server->delete();
            DeleteServer::dispatch(
                $this->server->id,
                $this->delete_from_hetzner,
                $this->server->hetzner_server_id,
                $this->server->cloud_provider_token_id,
                $this->server->team_id,
                $this->delete_from_vultr,
                $this->server->vultr_instance_id,
                $this->delete_from_digitalocean,
                $this->server->digitalocean_droplet_id,
                $this->delete_from_hostinger,
                $this->server->hostinger_virtual_machine_id,
                $this->remove_resources_from_server,
            );

            return redirectRoute($this, 'server.index');
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    private function deletesCloudServer(): bool
    {
        return $this->delete_from_hetzner || $this->delete_from_vultr || $this->delete_from_digitalocean || $this->delete_from_hostinger;
    }

    /**
     * The key is removed before the server record, while the connection still works.
     * Resources must be deleted first, because their delete jobs need the connection.
     */
    private function removeSshKey(): bool
    {
        if ($this->server->definedResources()->isNotEmpty()) {
            $this->dispatch('error', __('server.delete_the_resources_of_the_server'));

            return false;
        }
        if (! $this->server->settings->is_reachable) {
            $this->dispatch('error', __('server.the_server_is_not_reachable_so_the'));

            return false;
        }

        $context = [
            'team_id' => $this->server->team_id,
            'server_uuid' => $this->server->uuid,
            'server_name' => $this->server->name,
            'private_key_uuid' => $this->server->privateKey?->uuid,
        ];
        try {
            $removed = AuthorizedKeys::remove($this->server, $this->server->privateKey);
        } catch (\Throwable $e) {
            auditLog('ui.server.ssh_key_removed', [...$context, 'result' => 'failed'], 'warning');
            $this->dispatch('error', __('server.the_ssh_key_was_not_removed', ['error' => htmlspecialchars(remove_iip($e->getMessage()), ENT_QUOTES, 'UTF-8')]));

            return false;
        }
        auditLog('ui.server.ssh_key_removed', [...$context, 'result' => $removed ? 'removed' : 'kept_for_other_server']);

        return true;
    }

    public function render()
    {
        $checkboxes = [];

        $resourcesToDelete = $this->server->primaryResources();
        $detachedApplications = $this->server->additionalApplications();

        if ($resourcesToDelete->isNotEmpty() && ! $this->server->isTransferredAway()) {
            $checkboxes[] = [
                'id' => 'force_delete_resources',
                'label' => "Delete all resources ({$resourcesToDelete->count()} total): ".$resourcesToDelete->pluck('name')->implode(', '),
                'default_warning' => __('server.server_cannot_be_deleted_while_it'),
            ];
            $checkboxes[] = [
                'id' => 'remove_resources_from_server',
                'label' => 'Also remove the containers, volumes, and files of these resources from the server',
                'default_warning' => 'The resources are deleted only from Coolify. Their containers, volumes, and files stay on the server and keep running.',
            ];
        }

        $canDeleteFromProvider = ! $this->server->isTransferredAway();

        if ($canDeleteFromProvider && $this->server->definedResources()->isEmpty() && AuthorizedKeys::canRunOn($this->server) && $this->server->settings->is_reachable) {
            $checkboxes[] = [
                'id' => 'remove_ssh_key',
                'label' => 'Remove the public key of this server\'s SSH key from ~/.ssh/authorized_keys on the server',
                'default_warning' => 'The public key stays on the server, so this SSH key can still log in.',
            ];
        }

        if ($canDeleteFromProvider && $this->server->hetzner_server_id) {
            $checkboxes[] = [
                'id' => 'delete_from_hetzner',
                'label' => __('server.also_delete_server_from_hetzner_cloud'),
                'default_warning' => __('server.the_actual_server_on_hetzner_cloud'),
            ];
        }

        if ($canDeleteFromProvider && $this->server->vultr_instance_id) {
            $checkboxes[] = [
                'id' => 'delete_from_vultr',
                'label' => __('server.also_delete_server_from_vultr'),
                'default_warning' => __('server.the_actual_server_on_vultr_will'),
            ];
        }

        if ($canDeleteFromProvider && $this->server->digitalocean_droplet_id) {
            $checkboxes[] = [
                'id' => 'delete_from_digitalocean',
                'label' => __('server.also_delete_droplet_from_digitalocean'),
                'default_warning' => __('server.the_actual_droplet_on_digitalocean_will'),
            ];
        }

        if ($canDeleteFromProvider && $this->server->hostinger_virtual_machine_id) {
            $checkboxes[] = [
                'id' => 'delete_from_hostinger',
                'label' => __('server.also_delete_vps_from_hostinger_at'),
                'default_warning' => __('server.the_vps_on_hostinger_will_not'),
            ];
        }

        return view('livewire.server.delete', [
            'checkboxes' => $checkboxes,
            'resourcesToDelete' => $resourcesToDelete,
            'detachedApplications' => $detachedApplications,
        ]);
    }
}
