<?php

namespace App\Livewire\Project\Database\Mongodb;

use App\Actions\Database\StartDatabaseProxy;
use App\Actions\Database\StopDatabaseProxy;
use App\Models\Server;
use App\Models\StandaloneMongodb;
use App\Services\ProjectConfig\ManagedResources;
use App\Support\DatabaseGeneralSettings;
use Exception;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class General extends Component
{
    use AuthorizesRequests;

    public ?Server $server = null;

    public StandaloneMongodb $database;

    public string $name;

    public ?string $description = null;

    public ?string $mongoConf = null;

    public string $mongoInitdbRootUsername;

    public string $mongoInitdbRootPassword;

    public string $mongoInitdbDatabase;

    public string $image;

    public ?string $portsMappings = null;

    public ?bool $isPublic = null;

    public mixed $publicPort = null;

    public mixed $publicPortTimeout = 3600;

    public bool $isLogDrainEnabled = false;

    public ?string $customDockerRunOptions = null;

    public bool $isPasswordHiddenForMember = false;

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
        } catch (Exception $e) {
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
            $this->mongoConf = $canSeeCredentials ? $this->database->mongo_conf : null;
            $this->mongoInitdbRootUsername = $this->database->mongo_initdb_root_username;
            $this->mongoInitdbRootPassword = $canSeeCredentials ? $this->database->mongo_initdb_root_password : '';
            $this->mongoInitdbDatabase = $this->database->mongo_initdb_database;
            $this->image = $this->database->image;
            $this->portsMappings = $this->database->ports_mappings;
            $this->isPublic = $this->database->is_public;
            $this->publicPort = $this->database->public_port;
            $this->publicPortTimeout = $this->database->public_port_timeout;
            $this->isLogDrainEnabled = $this->database->is_log_drain_enabled;
            $this->customDockerRunOptions = $canSeeCredentials ? $this->database->custom_docker_run_options : null;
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
            $this->authorize('update', $this->database);

            if ($this->portsMappings) {
                $this->portsMappings = str($this->portsMappings)->replace(' ', '')->trim()->toString();
            }
            if (str($this->publicPort)->isEmpty()) {
                $this->publicPort = null;
            }
            if (str($this->mongoConf)->isEmpty()) {
                $this->mongoConf = null;
            }
            $this->syncData(true);
            $this->dispatch('success', __('database.database_updated'));
            $this->dispatch('databaseUpdated');
        } catch (Exception $e) {
            return handleError($e, $this);
        } finally {
            if (is_null($this->database->config_hash)) {
                $this->database->isConfigurationChanged(true);
            } else {
                $this->dispatch('configurationChanged');
            }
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
        return view('livewire.project.database.mongodb.general');
    }
}
