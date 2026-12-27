<div>
    <x-slot:title>
        {{ __('storage.limit_storage_coolify', ['limit' => data_get_str($storage, 'name')->limit(20)]) }}
    </x-slot>

    @php
        $storageRouteParameters = ['storage_uuid' => $storage->uuid];
        $showSettingsSidebar = in_array($currentRoute, ['storage.show', 'storage.resources', 'storage.danger'], true);
        $settingsMenuItems = [
            [
                'label' => __('common.general'),
                'route' => 'storage.show',
                'active' => $currentRoute === 'storage.show',
                'icon' => 'settings',
            ],
            [
                'label' => __('common.resources'),
                'route' => 'storage.resources',
                'active' => $currentRoute === 'storage.resources',
                'icon' => 'grid',
            ],
            [
                'label' => __('common.danger_zone'),
                'route' => 'storage.danger',
                'active' => $currentRoute === 'storage.danger',
                'icon' => 'danger',
            ],
        ];
    @endphp

    <x-dashboard.navbar section="storage" :parameters="$storageRouteParameters"
        :title="$storage->name"
        :subtitle="filled($storage->description) ? $storage->description : __('storage.s3_compatible_backup_destination')"
        :mobileTitleOnly="true" />

    @if ($showSettingsSidebar)
        <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0">
            <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
                <x-main-nav-menu back-label="Storage" back-title="Back to Integrations" :name="$storage->name"
                    data-settings-search-items="{{ json_encode(settingsSearchItems(['S3 storage' => $settingsMenuItems], $storageRouteParameters)) }}">
                    <nav aria-label="{{ __('storage.s3_storage_settings') }}"
                        class="grid grid-cols-1 gap-0.5">
                        @foreach ($settingsMenuItems as $menuItem)
                            @if ($menuItem['label'] === __('common.danger_zone'))
                                <div class="col-span-full my-2 border-t border-neutral-200 dark:border-white/[0.06]" aria-hidden="true"></div>
                            @endif
                            <a wire:key="storage-settings-{{ str($menuItem['label'])->slug() }}"
                                @class([
                                    'menu-item',
                                    'menu-item-active' => $menuItem['active'],
                                ])
                                {{ wireNavigate() }}
                                href="{{ route($menuItem['route'], $storageRouteParameters) }}">
                                <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                                <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                            </a>
                        @endforeach
                    </nav>
                </x-main-nav-menu>

                <div class="min-w-0">
                    @if ($currentRoute === 'storage.show')
                        <livewire:storage.form :storage="$storage" />
                    @elseif ($currentRoute === 'storage.resources')
                        <livewire:storage.resources :storage="$storage" :key="'resources-'.$storage->uuid" />
                    @elseif ($currentRoute === 'storage.danger')
                        <div class="application-settings-form">
                            <x-application.settings-section id="storage-danger-section" :title="__('common.danger_zone_2')"
                                :helper="__('storage.destructive_actions_for_this_s3_storage')">
                                <x-danger-zone :title="__('storage.delete_storage')">
                                            <p>
                                                {!! __('storage.permanently_delete_name_from_coolify_existing', ['name' => '<strong class="font-semibold text-black dark:text-fg">'.e($storage->name).'</strong>']) !!}
                                            </p>
                                            <ul class="space-y-1 text-xs">
                                                <li>{{ __('storage.backup_schedules_pointing_at_this_storage') }}</li>
                                                @if ($backupCount > 0)
                                                    <li>{{ __('storage.count_backup_schedule_s_currently_use', ['count' => $backupCount]) }}</li>
                                                @endif
                                                <li>{{ __('storage.bucket_contents_on_the_provider_are') }}</li>
                                                <li>{{ __('storage.this_storage_destination_cannot_be_restored') }}</li>
                                            </ul>
                                        <x-slot:action>
                                            @can('delete', $storage)
                                                <x-modal-confirmation :title="__('storage.confirm_storage_deletion')" isErrorButton
                                                    :buttonTitle="__('common.delete')" submitAction="delete"
                                                    :actions="array_filter([
                                                        __('storage.the_selected_storage_location_will_be'),
                                                        $backupCount > 0
                                                            ? $backupCount.' backup schedule(s) will stop saving to S3. Existing objects in this storage will not be deleted.'
                                                            : null,
                                                    ])"
                                                    confirmationText="{{ $storage->name }}"
                                                    :confirmationLabel="__('common.please_confirm_the_execution_of_the_actions')"
                                                    :shortConfirmationLabel="__('common.storage_name')" :confirmWithPassword="false"
                                                    :step2ButtonText="__('common.permanently_delete')" />
                                            @else
                                                <x-forms.button isError disabled :tooltip="__('storage.you_do_not_have_permission_to')">
                                                    {{ __('common.delete') }}
                                                </x-forms.button>
                                            @endcan
                                        </x-slot:action>
                                </x-danger-zone>

                                @cannot('delete', $storage)
                                    <div class="mt-4">
                                        <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                                            {{ __('storage.contact_a_team_administrator_if_this') }}
                                        </x-callout>
                                    </div>
                                @endcannot
                            </x-application.settings-section>
                        </div>
                    @endif
                </div>
            </div>
        </section>
    @endif
</div>
