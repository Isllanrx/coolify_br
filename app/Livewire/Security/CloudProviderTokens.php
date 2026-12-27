<?php

namespace App\Livewire\Security;

use App\Models\CloudProviderToken;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Http;
use Livewire\Component;

class CloudProviderTokens extends Component
{
    use AuthorizesRequests;

    public $tokens;

    public function mount(): void
    {
        $this->authorize('viewAny', CloudProviderToken::class);
        $this->loadTokens();
    }

    public function getListeners()
    {
        return [
            'tokenAdded' => 'loadTokens',
            'securityResourceChanged' => 'loadTokens',
        ];
    }

    public function loadTokens()
    {
        $this->tokens = CloudProviderToken::ownedByCurrentTeam()->get();
    }

    public function validateToken(int $tokenId)
    {
        try {
            $token = CloudProviderToken::ownedByCurrentTeam()->findOrFail($tokenId);
            $this->authorize('view', $token);

            if ($token->provider === 'hetzner') {
                $isValid = $this->validateHetznerToken($token->token);
                if ($isValid) {
                    $this->dispatch('success', __('security.hetzner_token_is_valid'));
                } else {
                    $this->dispatch('error', __('security.hetzner_token_validation_failed_please_check'));
                }
            } elseif ($token->provider === 'digitalocean') {
                $isValid = $this->validateDigitalOceanToken($token->token);
                if ($isValid) {
                    $this->dispatch('success', __('security.digitalocean_token_is_valid'));
                } else {
                    $this->dispatch('error', __('security.digitalocean_token_validation_failed_please_check'));
                }
            } elseif ($token->provider === 'vultr') {
                $isValid = $this->validateVultrToken($token->token);
                if ($isValid) {
                    $this->dispatch('success', __('security.vultr_token_is_valid'));
                } else {
                    $this->dispatch('error', __('security.vultr_token_validation_failed_please_check'));
                }
            } elseif ($token->provider === 'hostinger') {
                $isValid = $this->validateHostingerToken($token->token);
                if ($isValid) {
                    $this->dispatch('success', __('security.hostinger_token_is_valid'));
                } else {
                    $this->dispatch('error', __('security.hostinger_token_validation_failed_please_check'));
                }
            } else {
                $this->dispatch('error', __('security.unknown_provider'));
            }

            auditLog('ui.cloud_token.validated', [
                'team_id' => currentTeam()->id,
                'cloud_token_uuid' => $token->uuid,
                'cloud_token_name' => $token->name,
                'provider' => $token->provider,
                'valid' => $isValid ?? false,
            ]);
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    private function validateHetznerToken(string $token): bool
    {
        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->get('https://api.hetzner.cloud/v1/servers?per_page=1');

            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function validateDigitalOceanToken(string $token): bool
    {
        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->get('https://api.digitalocean.com/v2/account');

            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function validateVultrToken(string $token): bool
    {
        try {
            $response = Http::withToken($token)
                ->timeout(10)
                ->get('https://api.vultr.com/v2/account');

            return $response->successful();
        } catch (\Throwable $e) {
            return false;
        }
    }

    private function validateHostingerToken(string $token): bool
    {
        try {
            return Http::withToken($token)
                ->acceptJson()
                ->timeout(10)
                ->get('https://developers.hostinger.com/api/vps/v1/virtual-machines')
                ->successful();
        } catch (\Throwable) {
            return false;
        }
    }

    public function deleteToken(int $tokenId)
    {
        try {
            $token = CloudProviderToken::ownedByCurrentTeam()->findOrFail($tokenId);
            $this->authorize('delete', $token);

            // Check if any servers are using this token
            if ($token->hasServers()) {
                $serverCount = $token->serverCount();
                $this->dispatch('error', __('security.cannot_delete_this_token_it_is', ['server_count' => $serverCount]));

                return;
            }

            $tokenUuid = $token->uuid;
            $tokenName = $token->name;
            $tokenProvider = $token->provider;
            $token->delete();
            $this->loadTokens();

            auditLog('ui.cloud_token.deleted', [
                'team_id' => currentTeam()->id,
                'cloud_token_uuid' => $tokenUuid,
                'cloud_token_name' => $tokenName,
                'provider' => $tokenProvider,
            ]);

            $this->dispatch('success', __('security.cloud_provider_token_deleted_successfully'));
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        return view('livewire.security.cloud-provider-tokens', [
            'tokens' => $this->tokens ?? collect(),
        ]);
    }
}
