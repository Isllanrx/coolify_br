<div>
    @if ($this->showBadge)
        <div
            class="mb-4 flex items-center justify-between gap-3 rounded-lg px-4 py-3 text-[13px] ring-1 ring-inset bg-coollabs/[0.06] text-coollabs ring-coollabs/20 dark:bg-warning/[0.06] dark:text-warning dark:ring-warning/20">
            <a href="{{ $href }}" {{ wireNavigate() }}
                class="inline-flex min-w-0 items-center gap-2 hover:underline underline-offset-4">
                <x-reicon name="server-update" class="size-4 shrink-0" />
                <span class="truncate">
                    {{ __('service.a_newer_version_of_the_headline', ['headline' => str($service->service_type)->headline()]) }}
                </span>
            </a>
            <div class="flex shrink-0 items-center gap-3">
                <a href="{{ $href }}" {{ wireNavigate() }}
                    class="font-medium underline underline-offset-4">{{ __('service.review_changes') }}</a>
                <button type="button" wire:click="dismiss" title="{{ __('service.dismiss_until_the_next_version') }}"
                    class="flex size-6 items-center justify-center rounded-md text-coollabs/70 transition-colors hover:bg-coollabs/10 hover:text-coollabs dark:text-warning/70 dark:hover:bg-warning/10 dark:hover:text-warning">
                    <x-reicon name="x" class="size-3.5" />
                    <span class="sr-only">{{ __('service.dismiss_update') }}</span>
                </button>
            </div>
        </div>
    @endif
</div>
