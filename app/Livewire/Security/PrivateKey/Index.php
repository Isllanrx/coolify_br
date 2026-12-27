<?php

namespace App\Livewire\Security\PrivateKey;

use App\Actions\PrivateKey\GeneratePrivateKey;
use App\Models\PrivateKey;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class Index extends Component
{
    use AuthorizesRequests;

    public ?string $selectedPrivateKeyUuid = null;

    public function getListeners(): array
    {
        return [
            'securityResourceChanged' => '$refresh',
            'privateKeyCreated' => 'refreshResources',
            'privateKeyDeleted' => 'refreshResources',
            'privateKeyUpdated' => 'refreshResources',
            'modalClosed' => 'closeEditor',
        ];
    }

    public function openEditor(string $privateKeyUuid): void
    {
        $privateKey = PrivateKey::ownedByCurrentTeam()->whereUuid($privateKeyUuid)->firstOrFail();
        $this->authorize('view', $privateKey);

        $this->selectedPrivateKeyUuid = $privateKey->uuid;
    }

    public function closeEditor(): void
    {
        $this->selectedPrivateKeyUuid = null;
    }

    public function refreshResources(): void
    {
        $this->closeEditor();
        $this->dispatch('close-modal');
    }

    public function generatePrivateKey(string $type)
    {
        try {
            $this->authorize('create', PrivateKey::class);

            if (GeneratePrivateKey::run($type, currentTeam()->id) === null) {
                $this->dispatch('error', __('common.invalid_private_key_type'));

                return;
            }

            $this->dispatch('success', __('security.private_key_generated_successfully'));
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        $privateKeys = PrivateKey::ownedByCurrentTeam(['name', 'uuid', 'is_git_related', 'description', 'team_id', 'private_key'])->get();

        return view('livewire.security.private-key.index', [
            'privateKeys' => $privateKeys,
        ])->layout('components.layout');
    }

    public function cleanupUnusedKeys()
    {
        try {
            $this->authorize('create', PrivateKey::class);
            PrivateKey::cleanupUnusedKeys();
            $this->dispatch('success', __('security.unused_keys_have_been_cleaned_up'));
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }
}
