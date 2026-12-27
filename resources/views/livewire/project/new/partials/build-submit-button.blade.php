{{-- Main button of the build configuration. With coolify.json selected, it creates the resources from the file. --}}
@if ($this->usesConfigFile())
    @if ($configPlan && empty($configPlan['errors']))
        <x-forms.button type="button" wire:click="{{ $configSource === 'template' ? 'useConfigTemplate' : 'useConfigFile' }}" isHighlighted :disabled="! $this->canCreateFromConfigFile()">
            {{ __('new_resource.create_resources') }}
        </x-forms.button>
    @else
        <x-forms.button type="button" wire:click="previewConfigFile">{{ __('common.show_plan') }}</x-forms.button>
    @endif
@else
    <x-forms.button type="submit" wire:target="submit" isHighlighted>{{ __('common.continue') }}</x-forms.button>
@endif
