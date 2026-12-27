@php
    // Preview and production variables are split into labelled groups instead of a
    // shared "Type" column, so the column is dropped and rows are headed by scope.
    $groupByScope = $showPreview;
    $showEnvironmentType = false;
    $activeFilterCount = count($variableFilters) + count($serviceFilters) + ($environmentFilter !== 'all' ? 1 : 0);
    $filterLabels = [
        'managed' => __('common.managed'), 'user' => __('project.user_defined'), 'buildtime' => __('project.buildtime'),
        'runtime' => __('project.runtime'), 'multiline' => __('common.multiline'), 'literal' => __('project.literal'),
    ];
    $activeFilterLabels = collect($variableFilters)->map(fn ($filter) => $filterLabels[$filter] ?? $filter);
    $activeFilterLabels = $activeFilterLabels->merge($serviceFilters);
    if ($environmentFilter !== 'all') {
        $activeFilterLabels->push(str($environmentFilter)->headline()->toString());
    }
    $activeFilterText = $activeFilterLabels->implode(', ');
    $canBulkEdit = auth()->user()?->can('manageEnvironment', $resource) ?? false;
@endphp
<div class="flex flex-col gap-4" wire:init="loadEnvironmentVariables"
    x-data="{
        selectedIds: [],
        pageIds() {
            return Array.from(this.$root.querySelectorAll('[data-env-select-id]'), (el) => Number(el.dataset.envSelectId));
        },
        get allSelected() {
            const ids = this.pageIds();
            return ids.length > 0 && ids.every((id) => this.selectedIds.includes(id));
        },
        get someSelected() {
            return this.selectedIds.length > 0 && !this.allSelected;
        },
        isSelected(id) {
            return this.selectedIds.includes(id);
        },
        toggleSelected(id) {
            this.selectedIds = this.isSelected(id)
                ? this.selectedIds.filter((selectedId) => selectedId !== id)
                : [...this.selectedIds, id];
        },
        toggleAll() {
            this.selectedIds = this.allSelected ? [] : this.pageIds();
        },
        applyAvailability(field, value) {
            if (this.selectedIds.length === 0) return;
            this.$wire.bulkUpdateAvailability(field, value, this.selectedIds);
        },
    }"
    x-on:environment-variable-selection-reset.window="selectedIds = []"
    x-on:focus-compose-environment-variable.window="const key = $event.detail.key; const focus = () => { const row = document.querySelector(`[data-env-key='${CSS.escape(key)}']`); if (!row) return false; row.scrollIntoView({ behavior: 'smooth', block: 'center' }); row.querySelector('[data-env-settings-trigger]')?.click(); return true; }; if (!focus()) { $wire.focusComposeEnvironmentVariable(key).then(() => requestAnimationFrame(focus)); }">
    <x-application.settings-section id="environment-variables-section" :title="__('project.environment_variables')"
        :helper="__('project.environment_variables_secrets_for_this_resource')">
        @can('manageEnvironment', $resource)
            <x-slot:actions>
                <x-forms.button wire:click='switch' wire:loading.attr="disabled"
                    wire:target="loadEnvironmentVariables,switch">
                    {{ $view === 'normal' ? __('common.developer_view') : __('common.normal_view') }}
                </x-forms.button>
            </x-slot:actions>
        @endcan
        @if ($view === 'normal')
            <div class="flex w-full flex-col gap-4">
                @if ($resourceClass === 'App\Models\Application')
                    <div class="grid w-full items-end gap-4 sm:grid-cols-2">
                        @if (data_get($resource, 'build_pack') !== 'dockercompose')
                            <x-forms.listbox id="is_env_sorting_enabled" :label="__('project.environment_variable_order')"
                                onChange="instantSave"
                                :helper="__('project.controls_how_environment_variables_are_ordered')"
                                :options="[
                                    ['value' => false, 'label' => __('common.creation_order')],
                                    ['value' => true, 'label' => __('common.alphabetical')],
                                ]" :disabled="! auth()->user()->can('manageEnvironment', $resource)" />
                        @endif
                        <x-forms.listbox id="use_build_secrets" :label="__('project.build_secrets')" onChange="instantSave"
                            :helper="__('project.docker_buildkit_secrets_keep_values_out')"
                            :options="[
                                ['value' => false, 'label' => __('project.standard_build_arguments')],
                                ['value' => true, 'label' => __('project.docker_buildkit_secrets')],
                            ]" :disabled="! auth()->user()->can('manageEnvironment', $resource)" />
                    </div>
                @endif
                <x-forms.checkbox instantSave="saveCoolifyDefaultVariables" id="include_coolify_default_variables"
                    :label="__('project.include_coolify_default_variables')"
                    :helper="__('project.adds_coolify_app_name_coolify_project')"
                    :disabled="! auth()->user()->can('manageEnvironment', $resource)" />
                @if ($this->hasLogRedactionSetting())
                    <div class="grid w-full items-end gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="redact_all_env_values_in_logs" :label="__('project.environment_values_in_logs')"
                            onChange="saveLogRedactionSetting"
                            :helper="__('project.hide_environment_variable_values_in_deployment')"
                            :options="[
                                ['value' => true, 'label' => __('project.hide_all_values')],
                                ['value' => false, 'label' => __('project.hide_locked_values_only')],
                            ]" :disabled="! auth()->user()->can('manageEnvironment', $resource)" />
                    </div>
                @endif
            </div>
        @else
            <form wire:submit.prevent='submit' class="flex w-full flex-col gap-4">
                @can('manageEnvironment', $resource)
                    <x-callout type="info" :title="__('common.note')">
                        {{ __('project.inline_comments_with_space_before_e') }} <code class="font-mono">KEY=value #comment</code>) are stripped.
                        To set flags, put <code class="font-mono"># coolify: literal buildtime=false runtime=false</code>
                        {{ __('project.directly_above_a_variable_line_without') }}
                    </x-callout>
                    <x-forms.textarea rows="10" class="whitespace-pre-wrap font-sans" id="variables"
                        wire:model="variables" :label="__('common.production')"></x-forms.textarea>
                    @if ($showPreview)
                        <x-forms.textarea rows="10" class="whitespace-pre-wrap font-sans" :label="__('common.preview_deployments_2')"
                            id="variablesPreview" wire:model="variablesPreview"></x-forms.textarea>
                    @endif
                    <x-unsaved-bar action="submit" />
                @else
                    <x-forms.textarea rows="10" class="whitespace-pre-wrap font-sans" id="variables"
                        wire:model="variables" :label="__('common.production')" disabled></x-forms.textarea>
                    @if ($showPreview)
                        <x-forms.textarea rows="10" class="whitespace-pre-wrap font-sans" :label="__('common.preview_deployments_2')"
                            id="variablesPreview" wire:model="variablesPreview" disabled></x-forms.textarea>
                    @endif
                @endcan
            </form>
        @endif
    </x-application.settings-section>

    {{-- Toolbar: search left; mass update (selected rows), filter, and add right --}}
    @if ($view === 'normal')
        <x-table.toolbar class="mt-2" aria-busy="{{ ! $readyToLoad ? 'true' : 'false' }}">
            <x-slot:search>
                <x-table.search :placeholder="__('project.search_environment_variables')"
                    loading-target="search,loadEnvironmentVariables" wire:model.live.debounce.300ms="search"
                    :disabled="! $readyToLoad" />
            </x-slot:search>
            @can('manageEnvironment', $resource)
                <div class="table-availability" x-cloak x-show="selectedIds.length > 0">
                    <x-table.dropdown panel-class="w-60!">
                        <x-slot:trigger>
                            <button type="button" aria-haspopup="listbox" :aria-expanded="open"
                                x-bind:title="`Change build time / runtime availability of ${selectedIds.length} selected ${selectedIds.length === 1 ? 'variable' : 'variables'}`"
                                class="button button-highlighted">
                                <x-reicon name="sliders" class="size-3.5 shrink-0" />
                                <span>{{ __('project.mass_update') }}</span>
                                <span x-text="selectedIds.length"
                                    class="shrink-0 rounded-full bg-neutral-100 px-1.5 py-0.5 text-[10px] font-medium text-neutral-500 dark:bg-white/[0.07] dark:text-fg-dim"></span>
                            </button>
                        </x-slot:trigger>
                        <span class="block px-2 pb-1 pt-2 text-[10px] font-medium uppercase tracking-wider text-neutral-400 dark:text-fg-faint">{{ __('project.build_time') }}</span>
                        <button type="button" class="listbox-option" @click="applyAvailability('is_buildtime', true); open = false">
                            <span>{{ __('common.available_during_build') }}</span>
                        </button>
                        <button type="button" class="listbox-option" @click="applyAvailability('is_buildtime', false); open = false">
                            <span>{{ __('project.not_available_during_build') }}</span>
                        </button>
                        <div class="my-1 border-t border-neutral-200 dark:border-white/10"></div>
                        <span class="block px-2 pb-1 pt-2 text-[10px] font-medium uppercase tracking-wider text-neutral-400 dark:text-fg-faint">{{ __('project.runtime') }}</span>
                        <button type="button" class="listbox-option" @click="applyAvailability('is_runtime', true); open = false">
                            <span>{{ __('project.available_in_the_container') }}</span>
                        </button>
                        <button type="button" class="listbox-option" @click="applyAvailability('is_runtime', false); open = false">
                            <span>{{ __('project.not_available_in_the_container') }}</span>
                        </button>
                    </x-table.dropdown>
                </div>
            @endcan
            <x-table.filter :active-count="$activeFilterCount" :active-text="$activeFilterText"
                reset-action="clearFilters">
                        @foreach ([
                            'managed' => __('common.managed'),
                            'user' => __('project.user_defined'),
                            'buildtime' => __('project.buildtime'),
                            'runtime' => __('project.runtime'),
                            'multiline' => __('common.multiline'),
                            'literal' => __('project.literal'),
                        ] as $value => $label)
                            <button type="button" class="listbox-option" wire:click="toggleVariableFilter('{{ $value }}')">
                                <span>{{ $label }}</span>
                                @php
                                    $selected = in_array($value, $variableFilters, true);
                                @endphp
                                <span @class([
                                    'flex size-4 shrink-0 items-center justify-center rounded-[5px] border',
                                    'border-coollabs bg-coollabs text-white dark:border-brand dark:bg-brand dark:text-white' => $selected,
                                    'border-neutral-300 bg-white dark:border-white/[0.14] dark:bg-white/[0.045]' => ! $selected,
                                ])>
                                    @if ($selected)
                                        <svg class="size-3" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                            <path d="m2.25 6.15 2.35 2.3 5.15-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                        </svg>
                                    @endif
                                </span>
                            </button>
                        @endforeach
                        @if ($showPreview)
                            <div class="my-1 border-t border-neutral-200 dark:border-white/10"></div>
                            @foreach (['all' => __('project.all_environments'), 'production' => __('common.production'), 'preview' => __('project.preview')] as $value => $label)
                                <button type="button" class="listbox-option" wire:click="setEnvironmentFilter('{{ $value }}')" @click="open = false">
                                    <span>{{ $label }}</span>
                                    <span @class([
                                        'flex size-4 shrink-0 items-center justify-center rounded-[5px] border',
                                        'border-coollabs bg-coollabs text-white dark:border-brand dark:bg-brand dark:text-white' => $environmentFilter === $value,
                                        'border-neutral-300 bg-white dark:border-white/[0.14] dark:bg-white/[0.045]' => $environmentFilter !== $value,
                                    ])>
                                        @if ($environmentFilter === $value)
                                            <svg class="size-3" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                                <path d="m2.25 6.15 2.35 2.3 5.15-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        @endif
                                    </span>
                                </button>
                            @endforeach
                        @endif
                        @if ($this->serviceFilterOptions !== [])
                            <div class="my-1 border-t border-neutral-200 dark:border-white/10"></div>
                            <div class="px-3 py-1 text-[11px] font-medium uppercase tracking-wide text-neutral-400 dark:text-fg-faint">{{ __('common.services') }}</div>
                            @foreach ($this->serviceFilterOptions as $serviceName)
                                <button type="button" class="listbox-option" wire:click="toggleServiceFilter(@js($serviceName))">
                                    <span class="truncate">{{ $serviceName }}</span>
                                    @php
                                        $serviceSelected = in_array($serviceName, $serviceFilters, true);
                                    @endphp
                                    <span @class([
                                        'flex size-4 shrink-0 items-center justify-center rounded-[5px] border',
                                        'border-coollabs bg-coollabs text-white dark:border-brand dark:bg-brand dark:text-white' => $serviceSelected,
                                        'border-neutral-300 bg-white dark:border-white/[0.14] dark:bg-white/[0.045]' => ! $serviceSelected,
                                    ])>
                                        @if ($serviceSelected)
                                            <svg class="size-3" viewBox="0 0 12 12" fill="none" aria-hidden="true">
                                                <path d="m2.25 6.15 2.35 2.3 5.15-5" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" />
                                            </svg>
                                        @endif
                                    </span>
                                </button>
                            @endforeach
                        @endif
            </x-table.filter>
            {{-- The table header, with its Name sort, is hidden on small screens (app.css, max-width: 768px). --}}
            <div class="min-[769px]:hidden">
                <x-table.sort>
                            @foreach (['default' => __('project.default_order'), 'name_asc' => __('common.name_a_z'), 'name_desc' => __('common.name_z_a')] as $value => $label)
                                <button type="button" class="listbox-option" wire:click="setTableSort('{{ $value }}')" @click="open = false">
                                    <span>{{ $label }}</span>
                                    @if ($tableSort === $value)<span>✓</span>@endif
                                </button>
                            @endforeach
                </x-table.sort>
            </div>
                @can('manageEnvironment', $resource)
                    {{-- Do not disable Add based on readyToLoad: modal-input uses wire:ignore, so a
                         disabled attribute painted on first load would never re-enable. --}}
                    <x-modal-input :title="__('project.new_environment_variable')" :closeOutside="false">
                        <x-slot:content>
                            <button type="button"
                                class="button button-highlighted">
                                <x-reicon name="plus" class="size-3.5" />
                                {{ __('common.add_2') }}
                            </button>
                        </x-slot:content>
                        <livewire:project.shared.environment-variable.add :resource="$resource" :showPreview="$showPreview" />
                    </x-modal-input>
                @endcan
        </x-table.toolbar>
    @endif

    @if ($view === 'normal')
        @if (! $readyToLoad)
            <div id="environment-table-section"
                class="application-settings-section-body is-flush mt-1 w-full scroll-mt-28" role="status">
                <span class="sr-only">{{ __('project.loading_environment_variables') }}</span>
                <x-skeleton.table flush :rows="6" />
            </div>
        @else
            @php
                $totalRows = $this->environmentVariableRowCount;
                $currentPage = $this->currentEnvironmentVariablePage;
                $lastPage = $this->environmentVariableLastPage;
                $firstVisibleRow = $totalRows === 0 ? 0 : ($currentPage - 1) * $perPage + 1;
                $lastVisibleRow = min($currentPage * $perPage, $totalRows);
            @endphp
            <div id="environment-table-section"
                class="application-settings-section-body relative mt-1 scroll-mt-28 {{ $totalRows > 0 ? 'is-flush' : '' }} w-full">
                @if ($this->isSearchActive && $totalRows === 0)
                    <x-empty size="sm" :title="__('project.no_environment_variables_found')"
                        :description="__('project.no_variables_match_your_search')" />
                @elseif ($totalRows > 0)
                    <div class="data-table w-full" x-bind:class="{ 'env-table-has-selection': selectedIds.length > 0 }">
                        <div class="environment-table-scroll relative">
                            <div class="transition-all"
                                wire:loading.class="pointer-events-none opacity-40 blur-[2px]"
                                wire:target="toggleVariableFilter,toggleServiceFilter,clearFilters,setEnvironmentFilter,setTableSort,setEnvironmentVariablePage,previousEnvironmentVariablePage,nextEnvironmentVariablePage,bulkUpdateAvailability">
                            <div class="data-table-header env-table-grid {{ $showEnvironmentType ? '' : 'env-table-grid-no-type' }} {{ $canBulkEdit ? 'env-table-grid-selectable' : '' }}">
                            @if ($canBulkEdit)
                                <x-table.checkbox :label="__('project.select_all_environment_variables_on_this')"
                                    x-bind:checked="allSelected" x-effect="$el.indeterminate = someSelected"
                                    x-on:change="toggleAll()" />
                            @endif
                            <x-table.sort-header :label="__('common.name')" asc="name_asc" desc="name_desc"
                                action="setTableSort" :current="$tableSort" />
                            <span class="text-center">{{ __('common.managed') }}</span>
                            @if ($showEnvironmentType)
                                <span>{{ __('common.type') }}</span>
                            @endif
                            <span class="text-center">{{ __('project.literal') }}</span>
                            <span class="text-center">{{ __('common.multiline') }}</span>
                            <span class="text-center">{{ __('project.buildtime') }}</span>
                            <span class="text-center">{{ __('project.runtime') }}</span>
                            <span class="text-right">{{ __('common.actions') }}</span>
                        </div>
                            @php $renderedScope = null; @endphp
                            @foreach ($this->environmentVariablePageRows as $row)
                            @if ($groupByScope && $row['scope'] !== $renderedScope)
                                @php $renderedScope = $row['scope']; @endphp
                                <div class="flex items-center gap-2 border-b border-neutral-200 bg-neutral-50 px-4 py-2 text-[12px] font-semibold text-neutral-700 dark:border-white/[0.08] dark:bg-white/[0.03] dark:text-fg">
                                    {{ $renderedScope === 'preview' ? __('common.preview_deployments_2') : __('common.production') }}
                                </div>
                            @endif
                            @if ($row['kind'] === 'managed')
                                <livewire:project.shared.environment-variable.show wire:key="{{ $row['id'] }}"
                                    :env="$row['environmentVariable']" :type="$resource->type()"
                                    :composeInfo="$row['composeInfo']" :showEnvironmentType="$showEnvironmentType"
                                    :sameAsProduction="$row['sameAsProduction']" :selectable="$canBulkEdit" />
                            @else
                                <livewire:project.shared.environment-variable.show-hardcoded
                                    wire:key="{{ $row['id'] }}" :env="$row['environmentVariable']"
                                    :isPreview="$row['scope'] === 'preview'" :showEnvironmentType="$showEnvironmentType"
                                    :resourceableType="get_class($resource)" :resourceableId="$resource->id"
                                    :selectable="$canBulkEdit" />
                            @endif
                            @endforeach
                            </div>
                            <x-table.loading
                                target="toggleVariableFilter,toggleServiceFilter,clearFilters,setEnvironmentFilter,setTableSort,setEnvironmentVariablePage,previousEnvironmentVariablePage,nextEnvironmentVariablePage,bulkUpdateAvailability"
                                :text="__('project.loading_environment_variables_2')" />
                        </div>
                        <x-table-pagination :from="$firstVisibleRow" :to="$lastVisibleRow" :total="$totalRows"
                            :current-page="$currentPage" :last-page="$lastPage"
                            wire-target="setEnvironmentVariablePage,previousEnvironmentVariablePage,nextEnvironmentVariablePage"
                            first-action="setEnvironmentVariablePage(1)"
                            previous-action="previousEnvironmentVariablePage"
                            next-action="nextEnvironmentVariablePage"
                            last-action="setEnvironmentVariablePage({{ $lastPage }})">
                            <x-slot:pageSize>
                                <x-page-size-select model="perPage" livewire storage-key="coolify.page-size.environment-variables" />
                            </x-slot:pageSize>
                        </x-table-pagination>
                    </div>
                @else
                    <div class="relative min-h-40">
                        <div wire:loading.class="pointer-events-none opacity-40 blur-[2px]" wire:target="clearFilters">
                            <x-empty size="sm" :title="__('project.no_environment_variables')"
                                :description="__('project.add_your_first_variable_with_the')"
                                icon-name="variables" />
                        </div>
                        <x-table.loading target="clearFilters" :text="__('project.loading_environment_variables_2')" />
                    </div>
                @endif
            </div>
        @endif
    @endif
</div>
