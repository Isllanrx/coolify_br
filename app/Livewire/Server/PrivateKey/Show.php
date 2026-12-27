<?php

namespace App\Livewire\Server\PrivateKey;

use App\Actions\Server\CheckServerConnection;
use App\Actions\Server\GenerateServerPrivateKey;
use App\Actions\Server\SetServerPrivateKey;
use App\Models\PrivateKey;
use App\Models\Server;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Livewire\Component;

class Show extends Component
{
    use AuthorizesRequests;

    public Server $server;

    public $privateKeys = [];

    public $parameters = [];

    public function mount(string $server_uuid)
    {
        try {
            $this->server = Server::ownedByCurrentTeam()->whereUuid($server_uuid)->firstOrFail();
            $this->loadPrivateKeys();
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    private function loadPrivateKeys(): void
    {
        $this->privateKeys = PrivateKey::where('team_id', $this->server->team_id)->get()
            ->where('is_git_related', false)
            ->sortBy(fn (PrivateKey $privateKey) => $privateKey->id !== $this->server->private_key_id)
            ->values();
    }

    public function setPrivateKey($privateKeyId)
    {
        $ownedPrivateKey = PrivateKey::where('team_id', $this->server->team_id)->find(filter_var($privateKeyId, FILTER_VALIDATE_INT, FILTER_NULL_ON_FAILURE));
        if (is_null($ownedPrivateKey)) {
            $this->dispatch('error', __('server.you_are_not_allowed_to_use'));

            return;
        }
        $this->authorize('update', $this->server);
        if ($this->server->isTransferredAway()) {
            $this->dispatch('error', __('server.the_private_key_of_a_transferred'));

            return;
        }
        try {
            Server::throttleValidation($this->server->team_id, $this->server->ip);
        } catch (ThrottleRequestsException $e) {
            return handleError($e, $this);
        }
        try {
            SetServerPrivateKey::run($this->server, $ownedPrivateKey);
            $this->loadPrivateKeys();
            $this->dispatch('success', __('server.private_key_updated_successfully'));
            $this->dispatch('refreshServerShow');
        } catch (\Exception $e) {
            $this->dispatch('error', $e->getMessage());
        }
    }

    public function generatePrivateKey(string $type): void
    {
        try {
            $this->authorize('create', PrivateKey::class);
            $this->authorize('update', $this->server);

            if (! in_array($type, GenerateServerPrivateKey::TYPES, true)) {
                $this->dispatch('error', __('common.invalid_private_key_type'));

                return;
            }

            $privateKey = GenerateServerPrivateKey::run($this->server, $type);

            $this->loadPrivateKeys();
            $this->dispatch('copyPublicKeyToClipboard', publicKey: $privateKey->public_key);
            $this->dispatch('success', __('common.private_key_created_successfully'));
        } catch (\Throwable $e) {
            handleError($e, $this);
        }
    }

    public function checkConnection()
    {
        try {
            $this->authorize('update', $this->server);
            CheckServerConnection::run($this->server);
            $this->dispatch('success', __('server.server_is_reachable_2'));
            $this->dispatch('refreshServerShow');
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        return view('livewire.server.private-key.show');
    }
}
