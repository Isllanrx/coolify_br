{{-- `.visible` pauses polling for the menu copy that CSS hides. --}}
<span wire:poll.5000ms.visible class="ml-auto flex shrink-0 items-center">
    @if ($this->isDeploying)
        <span role="img" aria-label="{{ __('application.deployment_in_progress') }}" data-tooltip="Deployment in progress"
            class="size-2 animate-pulse rounded-full bg-warning"></span>
    @endif
</span>
