<?php

namespace App\Livewire\Project\Database\Redis;

use App\Actions\Database\StartDatabaseProxy;
use App\Actions\Database\StopDatabaseProxy;
use App\Livewire\Project\Shared\EnvironmentVariable\All;
use App\Models\Server;
use App\Models\StandaloneRedis;
use App\Services\ProjectConfig\ManagedResources;
use App\Support\DatabaseGeneralSettings;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class General extends Component
{
    use AuthorizesRequests;

    public ?Server $server = null;

    public StandaloneRedis $database;

    public string $name;

    public ?string $description = null;

    public ?string $redisConf = null;

    public string $image;

    public ?string $portsMappings = null;

    public ?bool $isPublic = null;

    public mixed $publicPort = null;

    public mixed $publicPortTimeout = 3600;

    public bool $isLogDrainEnabled = false;

    public ?string $customDockerRunOptions = null;

    public ?string $redisUsername = null;

    public ?string $redisPassword = null;

    public string $redisVersion;

    public bool $isPasswordHiddenForMember = false;

    public bool $isPasswordLocked = false;

    public bool $isUsernameLocked = false;

    protected $listeners = [
        'envsUpdated' => 'refresh',
    ];

    protected function rules(): array
    {
        return DatabaseGeneralSettings::rules($this->database, $this->all());
    }

    protected function messages(): array
    {
        return DatabaseGeneralSettings::messages($this->database);
    }

    protected function validationAttributes(): array
    {
        return DatabaseGeneralSettings::attributes($this->database);
    }

    public function mount()
    {
        try {
            $this->authorize('view', $this->database);
            $this->syncData();
            $this->server = data_get($this->database, 'destination.server');
            if (! $this->server) {
                $this->dispatch('error', __('database.database_destination_server_is_not_configured'));

                return;
            }
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }

        $this->isPasswordHiddenForMember = ! ManagedResources::canUpdateIgnoringFile(auth()->user(), $this->database);
    }

    private function syncData(bool $toModel = false): void
    {
        if ($toModel) {
            $this->validate();
            DatabaseGeneralSettings::write($this->database, $this->all());
            $this->dispatch('name-changed', uuid: $this->database->uuid, name: $this->database->name);
        } else {
            $canSeeCredentials = ManagedResources::canUpdateIgnoringFile(auth()->user(), $this->database);
            $this->name = $this->database->name;
            $this->description = $this->database->description;
            $this->image = $this->database->image;
            $this->portsMappings = $this->database->ports_mappings;
            $this->isPublic = $this->database->is_public;
            $this->publicPort = $this->database->public_port;
            $this->publicPortTimeout = $this->database->public_port_timeout;
            $this->isLogDrainEnabled = $this->database->is_log_drain_enabled;
            $this->customDockerRunOptions = $canSeeCredentials ? $this->database->custom_docker_run_options : null;
            $this->redisVersion = $this->database->getRedisVersion();
            $this->isUsernameLocked = $this->database->isUsernameLocked();
            $this->redisUsername = $this->isUsernameLocked ? null : $this->database->redis_username;
            $this->redisConf = $canSeeCredentials ? $this->database->redis_conf : null;
            $this->isPasswordLocked = $this->database->isPasswordLocked();
            $this->redisPassword = $canSeeCredentials && ! $this->isPasswordLocked ? $this->database->redis_password : null;
        }
    }

    public function instantSaveAdvanced()
    {
        try {
            $this->authorize('update', $this->database);

            if (! $this->server->isLogDrainEnabled()) {
                $this->isLogDrainEnabled = false;
                $this->dispatch('error', __('common.log_drain_is_not_enabled_on'));

                return;
            }
            $this->syncData(true);
            $this->dispatch('success', __('database.database_updated'));
            $this->dispatch('success', __('common.you_need_to_restart_the_service'));
        } catch (Exception $e) {
            return handleError($e, $this);
        }
    }

    public function submit()
    {
        try {
            $this->authorize('manageEnvironment', $this->database);

            if ($this->portsMappings) {
                $this->portsMappings = str($this->portsMappings)->replace(' ', '')->trim()->toString();
            }
            $this->syncData(true);

            DatabaseGeneralSettings::writeRedisCredentials($this->database, $this->redisUsername, $this->redisPassword, $this->redisVersion);

            $this->dispatch('success', __('database.database_updated'));
            $this->dispatch('databaseUpdated');
        } catch (Exception $e) {
            return handleError($e, $this);
        } finally {
            $this->dispatch('refreshEnvs')->to(All::class);
        }
    }

    public function instantSave()
    {
        try {
            $this->authorize('update', $this->database);

            if ($this->isPublic && ! $this->publicPort) {
                $this->dispatch('error', __('common.public_port_is_required'));
                $this->isPublic = false;

                return;
            }
            if ($this->isPublic && ! str($this->database->status)->startsWith('running')) {
                $this->dispatch('error', __('common.database_must_be_started_to_be'));
                $this->isPublic = false;

                return;
            }
            $this->syncData(true);
            if ($this->isPublic) {
                StartDatabaseProxy::run($this->database);
                if (! $this->database->is_public) {
                    $this->isPublic = false;
                    $this->dispatch('error', __('common.public_port_public_port_is_already', ['public_port' => $this->publicPort]));

                    return;
                }
                $this->dispatch('success', __('common.database_is_now_publicly_accessible'));
            } else {
                StopDatabaseProxy::run($this->database);
                $this->dispatch('success', __('common.database_is_no_longer_publicly_accessible'));
            }
            $this->dispatch('databaseUpdated');
        } catch (\Throwable $e) {
            $this->authorize('update', $this->database);
            $this->isPublic = ! $this->isPublic;
            $this->syncData(true);

            return handleError($e, $this);
        }
    }

    public function refresh(): void
    {
        $this->database->refresh();
        $this->syncData();
    }

    public function render()
    {
        return view('livewire.project.database.redis.general');
    }

    public function isSharedVariable($name)
    {
        return $this->database->runtime_environment_variables()->where('key', $name)->where('is_shared', true)->exists();
    }
}
