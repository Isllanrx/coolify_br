<?php

namespace App\Livewire\Server\DockerRegistries;

use App\Models\Server;
use App\Services\DockerRegistryLogins;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Locked;
use Livewire\Attributes\On;
use Livewire\Component;
use Throwable;

#[Lazy]
class ServerRegistries extends Component
{
    use AuthorizesRequests;

    #[Locked]
    public Server $server;

    /** @var array<int, array{registry: string, logged_in: bool, source: ?string, username: ?string, used_by: array<int, array{type: string, name: string, link: ?string}>}> */
    public array $registries = [];

    public ?string $error = null;

    /** @var array<string, array{ok: bool, message: string}> result of the last login check, per registry */
    public array $loginChecks = [];

    public function mount(Server $server): void
    {
        $this->authorize('update', $server);
        $this->server = $server;
        $this->loadRegistries();
    }

    public function loadRegistries(): void
    {
        $this->authorize('update', $this->server);
        $this->error = null;
        $this->loginChecks = [];

        $loggedIn = [];
        if (! $this->server->isFunctional()) {
            $this->error = __('server.the_server_is_not_reachable_validate');
        } else {
            try {
                $loggedIn = DockerRegistryLogins::forServer($this->server);
            } catch (Throwable) {
                $this->error = __('server.could_not_read_the_docker_configuration');
            }
        }

        $this->registries = DockerRegistryLogins::rows($this->server, $loggedIn);
    }

    #[On('registryLoginsChanged')]
    public function refreshAfterLogin(int $serverId): void
    {
        if ($serverId === $this->server->id) {
            $this->loadRegistries();
        }
    }

    public function testLogin(string $registry): void
    {
        $this->authorize('update', $this->server);
        $registry = DockerRegistryLogins::normalizeRegistry($registry);
        $isLoggedIn = collect($this->registries)->contains(fn (array $row) => $row['registry'] === $registry && $row['logged_in']);
        if (! $isLoggedIn || ! preg_match(DockerRegistryLogins::REGISTRY_PATTERN, $registry)) {
            return;
        }

        try {
            DockerRegistryLogins::checkLogin($this->server, $registry);
            $this->loginChecks[$registry] = ['ok' => true, 'message' => __('server.the_login_works')];
            $this->dispatch('success', __('server.the_login_for_registry_works', ['registry' => $registry]));
        } catch (Throwable $exception) {
            $this->loginChecks[$registry] = ['ok' => false, 'message' => $exception->getMessage()];
            $this->dispatch('error', __('server.the_login_for_registry_does_not', ['registry' => $registry]), e($exception->getMessage()));
        }
    }

    public function logout(string $registry): void
    {
        $this->authorize('update', $this->server);
        $registry = DockerRegistryLogins::normalizeRegistry($registry);
        if (! preg_match(DockerRegistryLogins::REGISTRY_PATTERN, $registry)) {
            $this->dispatch('error', __('server.logout_failed'), __('server.the_registry_name_is_not_valid'));

            return;
        }

        try {
            DockerRegistryLogins::logout($this->server, $registry);
        } catch (Throwable $exception) {
            $this->dispatch('error', __('server.logout_failed'), e($exception->getMessage()));

            return;
        }

        DockerRegistryLogins::audit($this->server, 'logout', $registry);
        $this->dispatch('success', __('server.deleted_the_login_for_registry', ['registry' => $registry]));
        $this->loadRegistries();
    }

    public function placeholder(): View
    {
        return view('livewire.server.docker-registries.server-registries-placeholder');
    }

    public function render()
    {
        return view('livewire.server.docker-registries.server-registries');
    }
}
