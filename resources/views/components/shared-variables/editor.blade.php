@props([
    'resource',
    'variables',
    'type',
    'title',
    'view',
    'variablesLabel',
    'readOnlyKeys' => [],
])

@php
    $alphabeticalPositions = $variables->sortBy('key')->values()->pluck('id')->flip();
    $sharedVariableRows = $variables
        ->map(fn($variable) => [
            'key' => mb_strtolower($variable->key),
            'comment' => mb_strtolower($variable->comment ?? ''),
            'scope' => mb_strtolower(str($type)->headline()),
        ])
        ->values();
    $canvasUrl = match ($type) {
        'team' => route('shared-variables.team.canvas'),
        'project' => route('shared-variables.project.canvas', ['project_uuid' => $resource->uuid]),
        'environment' => route('shared-variables.environment.canvas', ['project_uuid' => $resource->project->uuid, 'environment_uuid' => $resource->uuid]),
        'server' => route('shared-variables.server.canvas', ['server_uuid' => $resource->uuid]),
    };
@endphp

<x-shared-variables.layout>
<div class="application-settings-form w-full" x-data="{
    sharedSearch: '',
    sharedSort: 'alphabetical',
    sortOpen: false,
    rows: @js($sharedVariableRows),
    get filteredCount() {
        const query = this.sharedSearch.trim().toLowerCase();
        if (!query) return this.rows.length;
        return this.rows.filter(row => [row.key, row.comment, row.scope].some(value => value.includes(query))).length;
    }
}">
    <x-application.settings-section :title="$title" flush>
        <x-slot:actions>
            <x-forms.button type="button" wire:click="switch" class="whitespace-nowrap">
                <x-reicon :name="$view === 'normal' ? 'browser-code' : 'unordered-list'" class="size-3.5" />
                <span class="max-sm:hidden">{{ $view === 'normal' ? __('common.developer_view') : __('common.normal_view') }}</span>
                <span class="sm:hidden">{{ $view === 'normal' ? __('shared_variables.developer') : __('shared_variables.normal') }}</span>
            </x-forms.button>
            <x-canvas-view-toggle :views="['list' => ['List view', 'unordered-list']]" :list-url="url()->current()"
                :canvas-url="$canvasUrl" />
        </x-slot:actions>
        @if ($view === 'normal')
            <div
                class="flex flex-col gap-3 border-b border-neutral-200 p-3 sm:flex-row sm:items-center sm:justify-between dark:border-white/[0.08]">
                <div class="relative w-full sm:max-w-sm">
                    <x-reicon name="search"
                        class="pointer-events-none absolute top-1/2 left-2.5 z-10 size-3.5 -translate-y-1/2 text-neutral-400 dark:text-fg-faint" />
                    <input x-model.debounce.150ms="sharedSearch" type="search" placeholder="{{ __('shared_variables.search_variables') }}"
                        class="h-8! w-full rounded-lg! border-neutral-200! bg-white! py-0! pr-8! pl-8! text-[12px]! shadow-none! placeholder:text-neutral-400 focus:border-accent! focus:ring-0! dark:border-white/[0.08]! dark:bg-white/[0.035]! dark:text-fg! dark:placeholder:text-fg-faint">
                    <button x-cloak x-show="sharedSearch" @click="sharedSearch = ''" type="button"
                        class="absolute top-1/2 right-2 flex size-5 -translate-y-1/2 items-center justify-center rounded text-neutral-400 transition-colors hover:bg-neutral-100 hover:text-black dark:text-fg-faint dark:hover:bg-white/[0.07] dark:hover:text-fg"
                        aria-label="{{ __('common.clear_search') }}">
                        <x-reicon name="x" class="size-3" />
                    </button>
                </div>

                <div class="flex items-center gap-2">
                    <x-table.dropdown panel-class="w-48!">
                        <x-slot:trigger><button type="button" class="button" aria-haspopup="listbox" :aria-expanded="open">
                            <x-reicon name="sort-direction" class="size-3.5" />
                            {{ __('common.sort') }}
                        </button></x-slot:trigger>
                            <button type="button" class="listbox-option"
                                @click="sharedSort = 'alphabetical'; close()">
                                <span>{{ __('common.alphabetical') }}</span>
                                <svg x-show="sharedSort === 'alphabetical'" class="size-3.5 shrink-0" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M5 12l5 5 9-11" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                            <button type="button" class="listbox-option"
                                @click="sharedSort = 'creation'; close()">
                                <span>{{ __('common.creation_order') }}</span>
                                <svg x-show="sharedSort === 'creation'" class="size-3.5 shrink-0" viewBox="0 0 24 24"
                                    fill="none">
                                    <path d="M5 12l5 5 9-11" stroke="currentColor" stroke-width="2"
                                        stroke-linecap="round" stroke-linejoin="round" />
                                </svg>
                            </button>
                    </x-table.dropdown>

                    @can('update', $resource)
                        <x-modal-input :title="__('shared_variables.new_shared_variable')">
                            <x-slot:content>
                                <button type="button"
                                    class="button button-highlighted">
                                    <x-reicon name="plus" class="size-3.5" />
                                    {{ __('common.add_variable') }}
                                </button>
                            </x-slot:content>
                            <livewire:project.shared.environment-variable.add :shared="true" />
                        </x-modal-input>
                    @endcan
                </div>
            </div>

            @if ($variables->isEmpty())
                <div class="p-3">
                    <x-empty :title="__('shared_variables.no_shared_variables')"
                        :description="__('shared_variables.add_a_variable_to_make_it')"
                        icon-name="variables" size="sm" />
                </div>
            @else
                <div class="data-table flex w-full flex-col">
                    <div class="data-table-header env-table-grid-shared order-[-1]">
                        <span>{{ __('common.name') }}</span>
                        <span>{{ __('common.scope_2') }}</span>
                        <span>{{ count($readOnlyKeys) ? __('shared_variables.value_comment') : __('common.comment') }}</span>
                        <span class="text-center">{{ __('common.multiline') }}</span>
                        <span class="text-right">{{ __('common.actions') }}</span>
                    </div>
                    @foreach ($variables as $env)
                        @if (in_array($env->key, $readOnlyKeys))
                            <div wire:key="shared-variable-{{ $type }}-{{ $env->id }}" class="env-table-item"
                                :style="`order: ${sharedSort === 'alphabetical' ? {{ $alphabeticalPositions[$env->id] }} : {{ $loop->index }}}`"
                                x-show="@js(mb_strtolower($env->key . ' ' . ($env->comment ?? '') . ' ' . $type)).includes(sharedSearch.trim().toLowerCase())">
                                <div class="data-table-row env-table-grid-shared">
                                    <div class="min-w-0">
                                        <div class="env-key-label truncate font-mono text-[13px]" title="{{ $env->key }}">{{ $env->key }}</div>
                                        <div class="text-[11px] text-neutral-500 dark:text-fg-dim">{{ __('shared_variables.built_in_read_only') }}</div>
                                    </div>
                                    <span class="env-type-desktop text-[13px] text-neutral-500 dark:text-fg-dim">{{ str($type)->headline() }}</span>
                                    <span class="min-w-0 truncate font-mono text-[13px]" title="{{ $env->value }}">{{ $env->value }}</span>
                                    <span class="data-table-cell-dash">-</span>
                                    <span class="justify-self-end text-neutral-400 dark:text-fg-faint" title="{{ __('shared_variables.built_in_variable_managed_by_coolify') }}"><x-reicon name="keys" class="size-3.5" /></span>
                                </div>
                            </div>
                        @else
                            <livewire:project.shared.environment-variable.show
                                wire:key="shared-variable-{{ $type }}-{{ $env->id }}" :env="$env"
                                :type="$type" :tableAlphabeticalOrder="$alphabeticalPositions[$env->id]"
                                :tableCreationOrder="$loop->index" />
                        @endif
                    @endforeach
                    <div
                        class="order-[9999] flex min-h-11 items-center border-t border-neutral-200 px-4 text-[11px] text-neutral-500 dark:border-white/[0.08] dark:text-fg-faint">
                        <span x-text="`${filteredCount} ${filteredCount === 1 ? 'variable' : 'variables'}`"></span>
                    </div>
                </div>
            @endif
        @else
            @if ($variables->whereIn('key', $readOnlyKeys)->isNotEmpty())
                <div class="border-b border-neutral-200 p-4 dark:border-white/[0.08]">
                    <div class="mb-2 text-[12px] text-neutral-500 dark:text-fg-dim">{{ __('shared_variables.built_in_read_only') }}</div>
                    @foreach ($variables->whereIn('key', $readOnlyKeys)->sortBy('key') as $env)
                        <div class="break-all font-mono text-[13px]">{{ $env->key }}={{ $env->value }}</div>
                    @endforeach
                </div>
            @endif
            <form wire:submit="submit" class="flex flex-col gap-4 p-4">
                <x-unsaved-bar action="submit" />
                <x-callout type="info" :title="__('common.note')">
                    {{ __('shared_variables.to_make_a_variable_literal_put') }} <code class="font-mono"># coolify: literal</code> {{ __('shared_variables.directly_above_its_line_without_this') }}
                </x-callout>
                <x-forms.textarea canGate="update" :canResource="$resource" rows="20"
                    class="whitespace-pre-wrap" id="variables" wire:model="variables" monospace
                    :label="$variablesLabel" />
            </form>
        @endif
    </x-application.settings-section>
</div>
</x-shared-variables.layout>
