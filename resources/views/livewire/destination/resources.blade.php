<div>
    <x-slot:title>
        {{ $destination->name }} {{ __('common.resources') }} | Coolify
    </x-slot>

    <x-dashboard.navbar section="destination" :parameters="['destination_uuid' => $destination->uuid]"
        :title="$destination->name" :subtitle="__('destination.applications_databases_and_services_on_this')"
        :mobileTitleOnly="true" />

    <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0">
        <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
            @include('livewire.destination.sidebar', ['destination' => $destination])

            <div class="min-w-0">
                <div x-data="{ search: '' }" class="application-settings-form">
                    <x-application.settings-section :title="__('common.resources')"
                        :description="__('destination.applications_databases_and_services_connected_to')" flush>
                        @if (count($resources) === 0)
                            <x-empty :title="__('destination.no_resources_use_this_destination')"
                                :description="__('destination.resources_will_appear_here_after_they')"
                                icon-name="destinations" size="sm" />
                        @else
                            <div class="border-b border-neutral-200 p-3 dark:border-white/[0.08]">
                                <div class="relative w-full max-w-sm">
                                    <x-reicon name="search"
                                        class="pointer-events-none absolute top-1/2 left-2.5 z-10 size-3.5 -translate-y-1/2 text-neutral-400 dark:text-fg-faint" />
                                    <input x-model.debounce.150ms="search" type="search" placeholder="{{ __('common.search_resources') }}"
                                        class="h-8! w-full rounded-lg! border-neutral-200! bg-white! py-0! pr-3! pl-8! text-[12px]! shadow-none! placeholder:text-neutral-400 focus:border-accent! focus:ring-0! dark:border-white/[0.08]! dark:bg-white/[0.035]! dark:text-fg! dark:placeholder:text-fg-faint">
                                </div>
                            </div>

                            <div class="overflow-x-auto">
                                <div
                                    class="grid min-w-[680px] grid-cols-[minmax(10rem,.8fr)_minmax(10rem,.8fr)_minmax(12rem,1fr)_8rem] border-b border-neutral-200 bg-neutral-50 px-4 py-2.5 text-[11px] font-medium text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.05] dark:text-fg-faint">
                                    <div>{{ __('common.project') }}</div>
                                    <div>{{ __('common.environment') }}</div>
                                    <div>{{ __('common.resource') }}</div>
                                    <div>{{ __('common.type') }}</div>
                                </div>
                                @foreach ($resources as $row)
                                    @if ($row['url'])
                                        <a {{ wireNavigate() }} href="{{ $row['url'] }}"
                                            wire:key="destination-resource-{{ $row['type'] }}-{{ $row['uuid'] }}"
                                            x-show="search === '' || '{{ addslashes($row['search']) }}'.includes(search.toLowerCase())"
                                            class="grid min-h-13 min-w-[680px] grid-cols-[minmax(10rem,.8fr)_minmax(10rem,.8fr)_minmax(12rem,1fr)_8rem] items-center border-b border-neutral-200 px-4 py-2.5 text-[12px] transition-colors last:border-b-0 hover:bg-neutral-50 hover:no-underline dark:border-white/[0.07] dark:hover:bg-white/[0.025]">
                                            <span class="truncate text-neutral-500 dark:text-fg-dim">{{ $row['project'] }}</span>
                                            <span class="truncate text-neutral-500 dark:text-fg-dim">{{ $row['environment'] }}</span>
                                            <span class="truncate font-medium text-black dark:text-fg">{{ $row['name'] }}</span>
                                            <span class="text-neutral-500 dark:text-fg-dim">{{ match ($row['type']) { 'application' => __('common.application'), 'service' => __('common.service'), default => __('common.database') } }}</span>
                                        </a>
                                    @else
                                        <div wire:key="destination-resource-{{ $row['type'] }}-{{ $row['uuid'] }}"
                                            x-show="search === '' || '{{ addslashes($row['search']) }}'.includes(search.toLowerCase())"
                                            class="grid min-h-13 min-w-[680px] grid-cols-[minmax(10rem,.8fr)_minmax(10rem,.8fr)_minmax(12rem,1fr)_8rem] items-center border-b border-neutral-200 px-4 py-2.5 text-[12px] last:border-b-0 dark:border-white/[0.07]">
                                            <span class="truncate text-neutral-500 dark:text-fg-dim">{{ $row['project'] }}</span>
                                            <span class="truncate text-neutral-500 dark:text-fg-dim">{{ $row['environment'] }}</span>
                                            <span class="truncate font-medium text-black dark:text-fg">{{ $row['name'] }}</span>
                                            <span class="text-neutral-500 dark:text-fg-dim">{{ match ($row['type']) { 'application' => __('common.application'), 'service' => __('common.service'), default => __('common.database') } }}</span>
                                        </div>
                                    @endif
                                @endforeach
                            </div>
                        @endif
                    </x-application.settings-section>
                </div>
            </div>
        </div>
    </section>
</div>
