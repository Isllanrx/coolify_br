<div wire:init="load">
    <x-slot:title>
        {{ data_get_str($server, 'name')->limit(10) }} > {{ __('common.images') }} | Coolify
    </x-slot>

    <livewire:server.navbar :server="$server" />

    <div
        class="server-settings-workspace application-settings-workspace mt-4 grid w-full max-w-none min-w-0 gap-8 lg:mt-0 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
        <x-server.sidebar :server="$server" activeMenu="docker-images" />

        <div class="application-settings-form w-full min-w-0">
            <x-application.settings-section id="server-docker-images-section" :title="__('common.images')"
                :helper="__('server.docker_images_stored_on_this_server')"
                flush>
                @if ($usage)
                    <x-slot:badges>
                        <x-status-badge :status="__('server.total_size', ['size' => $usage['size']])" type="neutral" />
                        <x-status-badge :status="__('server.reclaimable_size', ['size' => $usage['reclaimable']])" type="warning" />
                    </x-slot:badges>
                @endif
                <x-slot:actions>
                    <x-forms.button wire:click="load">
                        <x-reicon name="refresh" class="size-3.5" />
                        {{ __('common.refresh') }}
                    </x-forms.button>
                </x-slot:actions>

                <div class="border-b border-neutral-200 p-3 dark:border-white/[0.08]">
                    <div class="relative w-full max-w-sm">
                        <x-reicon name="search"
                            class="pointer-events-none absolute top-1/2 left-2.5 z-10 size-3.5 -translate-y-1/2 text-neutral-400 dark:text-fg-faint" />
                        <input wire:model.live.debounce.300ms="search" type="search"
                            placeholder="{{ __('server.search_images_by_repository_tag_or') }}" aria-label="{{ __('server.search_images') }}"
                            class="h-8! w-full rounded-lg! border-neutral-200! bg-white! py-0! pr-8! pl-8! text-[12px]! shadow-none! placeholder:text-neutral-400 focus:border-accent! focus:ring-0! dark:border-white/[0.08]! dark:bg-white/[0.035]! dark:text-fg! dark:placeholder:text-fg-faint">
                    </div>
                </div>

                @if (!$loaded)
                    <div role="status">
                        <span class="sr-only">{{ __('server.reading_images_from_the_docker_daemon') }}</span>
                        <x-skeleton.table flush :rows="6" />
                    </div>
                @elseif ($visibleImages->isEmpty())
                    <div class="p-6">
                        <x-empty size="sm" :title="trim($search) !== '' ? __('server.no_matching_images') : __('server.no_images_found')" :description="trim($search) !== ''
                            ? __('server.try_another_repository_tag_or_id')
                            : __('server.images_pulled_or_built_on_this')" icon-name="layers" />
                    </div>
                @else
                    <div class="data-table transition-opacity" wire:loading.class="opacity-50 pointer-events-none" wire:target="setSort">
                        <div class="data-table-header server-images-table-grid">
                            <x-table.sort-header :label="__('common.repository')" asc="repository_asc" desc="repository_desc"
                                action="setSort" :current="$sort" />
                            <x-table.sort-header :label="__('common.tag')" asc="tag_asc" desc="tag_desc" action="setSort"
                                :current="$sort" />
                            <x-table.sort-header :label="__('server.image_id')" asc="id_asc" desc="id_desc" action="setSort"
                                :current="$sort" />
                            <x-table.sort-header :label="__('common.created')" asc="created_asc" desc="created_desc" first="desc"
                                action="setSort" :current="$sort" />
                            <x-table.sort-header :label="__('common.size')" asc="size_asc" desc="size_desc" first="desc"
                                action="setSort" :current="$sort" />
                            <x-table.sort-header :label="__('common.used_by')" asc="used_asc" desc="used_desc" action="setSort"
                                :current="$sort" />
                            <span class="text-right">{{ __('common.actions') }}</span>
                        </div>
                        @foreach ($visibleImages as $image)
                            <div wire:key="image-{{ $image['reference'] }}"
                                class="data-table-row server-images-table-grid border-b border-neutral-200 last:border-b-0 dark:border-white/[0.08]">
                                <div class="min-w-0 truncate text-[12px] font-medium text-neutral-950 dark:text-fg"
                                    title="{{ $image['repository'] }}">
                                    {{ $image['repository'] }}
                                </div>
                                <div class="min-w-0 truncate text-[11px] text-neutral-600 dark:text-fg-dim">
                                    {{ $image['tag'] }}
                                </div>
                                <div class="flex min-w-0 items-center gap-1">
                                    <span class="truncate font-mono text-[11px] text-neutral-600 dark:text-fg-dim">
                                        {{ $image['short_id'] }}
                                    </span>
                                    <x-copy-button :value="$image['id']" :label="__('server.copy_image_id')" />
                                </div>
                                <div class="truncate text-[11px] text-neutral-600 dark:text-fg-dim">
                                    {{ $image['created'] }}
                                </div>
                                <div class="text-[11px] text-neutral-600 dark:text-fg-dim">{{ $image['size'] }}</div>
                                <div class="min-w-0">
                                    @if ($image['containers'] === [])
                                        <x-status-badge :status="__('common.unused')" type="warning" />
                                    @else
                                        <span class="block truncate text-[11px] text-neutral-600 dark:text-fg-dim"
                                            title="{{ implode(', ', $image['containers']) }}">
                                            {{ implode(', ', $image['containers']) }}
                                        </span>
                                    @endif
                                </div>
                                <div class="flex justify-end">
                                    @if ($image['containers'] === [])
                                        @can('update', $server)
                                            <x-modal-confirmation :title="__('server.delete_docker_image')"
                                                submitAction="delete({{ $image['reference'] }})" :actions="[
                                                    __('server.delete_name_from_this_server', ['name' => $image['reference']]),
                                                    __('server.it_has_to_be_pulled_or'),
                                                ]"
                                                confirmationText="{{ $image['reference'] }}"
                                                :confirmationLabel="__('server.confirm_by_entering_the_image_reference')"
                                                :shortConfirmationLabel="__('common.image')" :step2ButtonText="__('server.delete_image')"
                                                isErrorButton :confirmWithPassword="false">
                                                <x-slot:trigger>
                                                    <button type="button"
                                                        class="icon-button shrink-0 text-red-500 hover:text-red-600 dark:text-red-400 dark:hover:text-red-300"
                                                        title="{{ __('server.delete_image_2') }}" aria-label="Delete {{ $image['reference'] }}">
                                                        <x-reicon name="trash" class="size-3.5" />
                                                    </button>
                                                </x-slot:trigger>
                                            </x-modal-confirmation>
                                        @endcan
                                    @endif
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <x-table-pagination :from="$visibleImages->firstItem()" :to="$visibleImages->lastItem()"
                        :total="$visibleImages->total()" :current-page="$visibleImages->currentPage()"
                        :last-page="$visibleImages->lastPage()" wire-target="previousPage,nextPage,perPage"
                        previous-action="previousPage" next-action="nextPage">
                        <x-slot:pageSize>
                            <x-page-size-select model="perPage" livewire
                                storage-key="coolify.page-size.server-docker-images" />
                        </x-slot:pageSize>
                    </x-table-pagination>
                @endif
            </x-application.settings-section>
        </div>
    </div>
</div>
