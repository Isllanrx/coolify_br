<?php

namespace App\Livewire\Server\New;

use App\Enums\ProxyTypes;
use App\Enums\ServerRole;
use App\Livewire\Server\New\Concerns\SetsImageScanning;
use App\Models\PrivateKey;
use App\Models\Server;
use App\Models\Team;
use App\Rules\ValidServerIp;
use App\Support\ValidationPatterns;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ByIp extends Component
{
    use AuthorizesRequests;
    use SetsImageScanning;

    #[Locked]
    public $private_keys;

    #[Locked]
    public $limit_reached;

    public ?int $private_key_id = null;

    public $new_private_key_name;

    public $new_private_key_description;

    public $new_private_key_value;

    public string $name;

    public ?string $description = null;

    public string $ip;

    public string $user = 'root';

    public int $port = 22;

    public string $server_role = ServerRole::BOTH->value;

    public function mount()
    {
        $this->name = generate_random_name();
        $this->private_key_id = $this->private_keys->first()?->id;
    }

    protected function rules(): array
    {
        return [
            'private_key_id' => ['nullable', 'integer', Rule::exists('private_keys', 'id')->where('team_id', currentTeam()->id)],
            'new_private_key_name' => 'nullable|string',
            'new_private_key_description' => 'nullable|string',
            'new_private_key_value' => 'nullable|string',
            'name' => ValidationPatterns::nameRules(),
            'description' => ValidationPatterns::descriptionRules(),
            'ip' => ['required', 'string', new ValidServerIp],
            'user' => ValidationPatterns::serverUsernameRules(),
            'port' => 'required|integer|between:1,65535',
            'server_role' => ['required', 'in:deployment,build,both'],
        ];
    }

    protected function messages(): array
    {
        return array_merge(ValidationPatterns::combinedMessages(), [
            'private_key_id.integer' => __('server.the_private_key_field_must_be'),
            'private_key_id.nullable' => __('server.the_private_key_field_is_optional'),
            'private_key_id.exists' => __('server.the_selected_private_key_is_invalid'),
            'new_private_key_name.string' => __('server.the_private_key_name_must_be'),
            'new_private_key_description.string' => __('server.the_private_key_description_must_be'),
            'new_private_key_value.string' => __('server.the_private_key_value_must_be'),
            'ip.required' => __('server.the_ip_address_domain_is_required'),
            'ip.string' => __('server.the_ip_address_domain_must_be'),
            'user.required' => __('server.the_user_field_is_required'),
            'user.string' => __('server.the_user_field_must_be_a'),
            ...ValidationPatterns::serverUsernameMessages(),
            'port.required' => __('server.the_port_field_is_required'),
            'port.integer' => __('server.the_port_field_must_be_an'),
            'port.between' => __('server.the_port_field_must_be_between'),
            'server_role.required' => __('server.the_server_role_field_is_required'),
            'server_role.in' => __('server.the_selected_server_role_is_invalid'),
        ]);
    }

    public function getListeners(): array
    {
        return [
            'privateKeyCreated' => 'handlePrivateKeyCreated',
        ];
    }

    public function setPrivateKey(string $private_key_id)
    {
        $this->private_key_id = $private_key_id;
    }

    public function generatePrivateKey(string $type): void
    {
        try {
            $this->authorize('create', PrivateKey::class);

            if (! in_array($type, ['ed25519', 'rsa'], true)) {
                $this->dispatch('error', __('common.invalid_private_key_type'));

                return;
            }

            $keyData = PrivateKey::generateNewKeyPair($type);
            $privateKey = PrivateKey::createAndStore([
                'name' => $keyData['name'],
                'description' => $keyData['description'],
                'private_key' => $keyData['private_key'],
                'team_id' => currentTeam()->id,
            ]);

            $this->handlePrivateKeyCreated($privateKey->id);
            $this->dispatch('success', __('common.private_key_created_successfully'));
        } catch (\Throwable $e) {
            handleError($e, $this);
        }
    }

    public function handlePrivateKeyCreated($keyId): void
    {
        $this->private_keys = PrivateKey::ownedAndOnlySShKeys()->where('id', '!=', 0)->get();
        $this->private_key_id = $keyId;
        $this->resetErrorBag('private_key_id');
    }

    public function instantSave()
    {
        // $this->dispatch('success', __('common.application_settings_updated'));
    }

    public function submit()
    {
        $this->validate();
        try {
            $this->authorize('create', Server::class);
            $this->ip = Server::normalizeIp($this->ip);
            if (Server::sshEndpointInUse($this->ip, $this->port)) {
                return $this->dispatch('error', __('onboarding.a_server_with_this_ip_domain'));
            }

            if (is_null($this->private_key_id)) {
                return $this->dispatch('error', __('server.you_must_select_a_private_key'));
            }
            if (Team::serverLimitReached()) {
                return $this->dispatch('error', __('common.you_have_reached_the_server_limit'));
            }
            $payload = [
                'name' => $this->name,
                'description' => $this->description,
                'ip' => $this->ip,
                'user' => $this->user,
                'port' => $this->port,
                'team_id' => currentTeam()->id,
                'private_key_id' => $this->private_key_id,
            ];
            if ($this->server_role === ServerRole::BUILD->value) {
                data_forget($payload, 'proxy');
            }
            $server = Team::createServerWithinLimit(currentTeam()->id, $payload);
            $server->proxy->set('status', 'exited');
            $server->proxy->set('type', ProxyTypes::TRAEFIK->value);
            $server->save();
            $server->settings->server_role = ServerRole::from($this->server_role);
            $server->settings->is_build_server = $this->server_role === ServerRole::BUILD->value;
            $server->settings->save();
            $this->applyImageScanning($server);

            return redirectRoute($this, 'server.show', [$server->uuid]);
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }
}
