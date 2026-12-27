{{-- Rendered inside the General form, so no <form> here: the button is type=button and Enter is handled explicitly. --}}
<div>
    <x-application.settings-section :title="__('database.connect_application')"
        :description="__('database.mount_the_data_volume_of_this')">
        @if ($this->connections->isNotEmpty() || $this->composeConnections->isNotEmpty())
            <div class="mb-4 divide-y divide-neutral-200 rounded-lg border border-neutral-200 dark:divide-white/[0.08] dark:border-white/[0.08]">
                @foreach ($this->connections as $connection)
                    <div wire:key="sqlite-connection-{{ $connection->id }}"
                        class="flex items-center justify-between gap-3 px-3 py-2 text-[13px]">
                        <span class="min-w-0 truncate">
                            <a href="{{ $connection->resource?->link() }}"
                                class="font-medium underline-offset-2 hover:underline">{{ $connection->resource?->name }}</a>
                            <span class="text-neutral-500 dark:text-fg-dim">{{ __('database.at_path', ['path' => $connection->mount_path]) }}</span>
                        </span>
                        <x-forms.button type="button" wire:click="unlink({{ $connection->id }})" class="!px-2.5 !text-xs"
                            canGate="update" :canResource="$database">
                            {{ __('database.unlink') }}
                        </x-forms.button>
                    </div>
                @endforeach
                @foreach ($this->composeConnections as $composeApplication)
                    <div wire:key="sqlite-compose-connection-{{ $composeApplication->id }}"
                        class="flex items-center justify-between gap-3 px-3 py-2 text-[13px]">
                        <span class="min-w-0 truncate">
                            <a href="{{ $composeApplication->link() }}"
                                class="font-medium underline-offset-2 hover:underline">{{ $composeApplication->name }}</a>
                            <span class="text-neutral-500 dark:text-fg-dim">{{ __('database.in_its_compose_file') }}</span>
                        </span>
                        <span class="shrink-0 text-xs text-neutral-500 dark:text-fg-dim">{{ __('database.remove_it_from_the_compose_file') }}</span>
                    </div>
                @endforeach
            </div>
        @endif
        @if (count($applicationOptions) === 0)
            <p class="text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                {{ __('database.no_applications_are_deployed_on_this') }}
            </p>
        @else
            <div class="flex flex-col gap-4">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.listbox searchable id="applicationUuid" :label="__('common.application')" required
                        :options="$applicationOptions" :placeholder="__('database.select_an_application')"
                        :searchPlaceholder="__('database.search_applications')" searchEmptyText="No matching applications"
                        :helper="__('database.docker_compose_applications_mount_the_volume')" />
                    <x-forms.input id="mountPath" :label="__('common.mount_path')" required placeholder="/var/lib/sqlite"
                        canGate="update" :canResource="$database" x-on:keydown.enter.prevent="$wire.connect()"
                        :helper="__('database.any_directory_inside_the_application_container', ['databases' => e(str($database->sqlite_databases)->replace(',', ', '))])" />
                </div>

                <div class="flex justify-end">
                    <x-forms.button type="button" wire:click="connect" canGate="update" :canResource="$database">
                        {{ __('database.mount_volume') }}
                    </x-forms.button>
                </div>

                @if ($composeSnippet)
                    <x-callout type="info" :title="__('database.add_the_volume_to_the_compose', ['name' => $composeApplicationName])">
                        <p>{{ __('database.add_these_lines_to_the_service') }}</p>
                        <div class="relative mt-2">
                            <pre
                                class="overflow-auto rounded-md bg-white p-3 pr-10 font-mono text-xs leading-5 text-neutral-700 ring-1 ring-neutral-200 dark:bg-black/20 dark:text-neutral-300 dark:ring-white/[0.08]">{{ $composeSnippet }}</pre>
                            <x-copy-button :value="$composeSnippet" :label="__('database.copy_compose_lines')"
                                class="absolute top-2 right-2" />
                        </div>
                    </x-callout>
                @endif
            </div>
        @endif
    </x-application.settings-section>
</div>
