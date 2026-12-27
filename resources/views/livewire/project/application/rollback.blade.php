<div class="flex flex-col gap-6" x-init="$wire.loadImages">
    <x-application.settings-section :title="__('application.rollback_images')"
        :helper="__('application.keep_previously_built_docker_images_available')" flush>
        <x-slot:actions>
            @can('view', $application)
                <x-forms.button wire:click="loadImages(true)">
                    {{ __('application.reload_images') }}
                </x-forms.button>
            @endcan
        </x-slot:actions>

        <form wire:submit="saveSettings"
            class="flex flex-col gap-4 border-b border-neutral-200 px-4 py-3.5 dark:border-white/[0.07]">
            <x-unsaved-bar action="saveSettings" />
            @if ($serverRetentionDisabled)
                <x-callout type="warning" :title="__('application.disabled_by_the_server')">
                    {{ __('application.image_retention_is_disabled_at_the') }}
                </x-callout>
            @endif

            <div class="max-w-sm">
                <x-forms.input id="dockerImagesToKeep" type="number" min="0" max="100"
                    :label="__('application.images_to_keep')"
                    :helper="__('application.set_to_0_to_keep_only')"
                    canGate="update" :canResource="$application" :disabled="$serverRetentionDisabled" />
            </div>
        </form>

        <div wire:target="loadImages" wire:loading.remove>
            @forelse ($images as $image)
                @php
                    $tag = data_get($image, 'tag');
                    $date = data_get($image, 'created_at');
                    $createdAt = \Illuminate\Support\Carbon::parse($date);
                    $isCommitSha = preg_match('/^[0-9a-f]{7,128}$/i', $tag);
                    $isPrTag = preg_match('/^pr-\d+$/', $tag);
                    $isRollbackable = $isCommitSha || $isPrTag;
                    $isCurrent = data_get($image, 'is_current');
                    $isRegistryImage = data_get($image, 'source') === 'registry';
                @endphp
                <div
                    class="flex flex-col gap-3 border-b border-neutral-200 px-4 py-3.5 last:border-b-0 sm:flex-row sm:items-center dark:border-white/[0.07]">
                    <div
                        class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-neutral-100 text-neutral-500 ring-1 ring-neutral-200 dark:bg-white/[0.05] dark:text-fg-dim dark:ring-white/[0.07]">
                        <x-reicon name="layers" class="size-[18px]" />
                    </div>
                    <div class="min-w-0 flex-1">
                        <div class="flex flex-wrap items-center gap-2">
                            <code class="truncate font-mono text-[13px] font-semibold text-black dark:text-fg">
                                {{ $tag }}
                            </code>
                            @if ($isCurrent)
                                <x-status-badge status="Running image" type="success" />
                            @elseif (!$isRollbackable)
                                <x-status-badge status="Rollback unavailable" type="neutral" />
                            @endif
                            @if ($isRegistryImage)
                                <x-status-badge status="In registry" type="neutral" />
                            @endif
                        </div>
                        <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                            {{ $isRegistryImage ? __('application.deployed') : __('application.built') }} {{ $createdAt->diffForHumans() }}
                            <span class="mx-1 text-neutral-300 dark:text-fg-faint">·</span>
                            {{ $date }}
                        </p>
                    </div>
                    @can('deploy', $application)
                        @if ($isCurrent)
                            <x-forms.button disabled :tooltip="__('application.this_image_is_currently_running')">
                                {{ __('common.rollback') }}
                            </x-forms.button>
                        @elseif (!$isRollbackable)
                            <x-forms.button disabled
                                :tooltip="__('application.only_commit_and_pull_request_image')">
                                {{ __('common.rollback') }}
                            </x-forms.button>
                        @else
                            <x-forms.button wire:click="rollbackImage('{{ $tag }}')">
                                {{ __('application.roll_back_to_this_image') }}
                            </x-forms.button>
                        @endif
                    @endcan
                </div>
            @empty
                <x-empty :title="__('application.no_rollback_images')"
                    :description="__('application.no_previous_application_images_are_stored')"
                    icon-name="layers" />
            @endforelse
        </div>

        <div class="w-full" wire:target="loadImages" wire:loading>
            <x-skeleton.list :rows="3" :label="__('application.loading_available_images')" />
        </div>
    </x-application.settings-section>
</div>
