<div>
    <x-slot:title>
        {{ __('settings.update_settings') }} | Coolify
    </x-slot>

    <x-settings.layout>
        <form wire:submit="submit" class="application-settings-form flex min-w-0 flex-col gap-6">
            {{-- Exclude is_auto_update_enabled (instantSave) so the bar does not flash. --}}
            <x-unsaved-bar action="submit" targets="update_check_frequency,auto_update_frequency,update_channel,update_custom_tag,docker_registry_url" />

            <x-application.settings-section :title="__('settings.updates')"
                :helper="__('settings.install_the_latest_coolify_version_manually')">
                <x-slot:actions>
                    <livewire:upgrade :full-button="true" key="settings-upgrade" />
                    <x-forms.button type="button" wire:click="checkManually">
                        <x-reicon name="refresh" class="size-3.5" />
                        {{ __('common.check_now') }}
                    </x-forms.button>
                </x-slot:actions>
                <div class="grid gap-4 lg:grid-cols-2">
                    {{-- Not live: a live update clears the dirty state, so the unsaved bar never opened for a channel change. --}}
                    <x-forms.listbox id="update_channel" :label="__('settings.channel')" :options="[
                        ['value' => 'stable', 'label' => 'Stable', 'description' => 'Stable releases'],
                        ['value' => 'preview', 'label' => 'Preview', 'description' => 'Betas and release candidates, then the stable release'],
                        ['value' => 'nightly', 'label' => 'Nightly', 'description' => 'Early access to the next version, two builds each day. Less tested'],
                        ['value' => 'custom', 'label' => 'Custom image', 'description' => 'A pinned image, such as the build of a pull request'],
                    ]"
                        :helper="__('settings.the_versions_this_instance_upgrades_to')" />

                    <div x-show="$wire.update_channel === 'custom'" @if ($update_channel !== 'custom') x-cloak @endif>
                        <x-forms.input required id="update_custom_tag" :label="__('settings.image_tag')" placeholder="pr-1234"
                            x-bind:required="$wire.update_channel === 'custom'"
                            :helper="__('settings.a_tag_of_ghcr_io_coollabsio')" />
                    </div>
                    <div x-show="$wire.update_channel !== 'custom'" @if ($update_channel === 'custom') x-cloak @endif
                        class="hidden lg:block"></div>

                    <div x-show="$wire.update_channel === 'stable'" @if ($update_channel !== 'stable') x-cloak @endif
                        class="lg:col-span-2">
                        <x-callout type="info" :title="__('settings.try_the_next_version_early')">
                            {{ __('settings.the_nightly_channel_installs_a_build') }}
                        </x-callout>
                    </div>
                    <div x-show="$wire.update_channel === 'nightly'" @if ($update_channel !== 'nightly') x-cloak @endif
                        class="lg:col-span-2">
                        <x-callout type="danger" :title="__('settings.nightly_builds_can_break_this_instance')">
                            {{ __('settings.nightly_builds_are_untested_builds_of') }}
                        </x-callout>
                    </div>
                    <div x-show="$wire.update_channel === 'custom'" @if ($update_channel !== 'custom') x-cloak @endif
                        class="lg:col-span-2">
                        <x-callout type="danger" :title="__('settings.a_custom_image_can_break_this')">
                            {{ __('settings.the_image_installs_only_when_you') }}
                        </x-callout>
                    </div>

                    <x-forms.input required id="update_check_frequency" :label="__('common.check_frequency')"
                        placeholder="0 * * * *"
                        :helper="__('settings.a_cron_expression_or_preset_such')" />

                    <x-forms.listbox id="docker_registry_url" :label="__('settings.docker_registry')" :options="[
                        ['value' => 'docker.io', 'label' => 'Docker Hub'],
                        ['value' => 'ghcr.io', 'label' => 'GitHub Container Registry'],
                    ]"
                        :helper="__('settings.switch_registries_if_the_current_source')" />

                    @if (!is_null(config('constants.coolify.autoupdate', null)))
                        <x-forms.listbox disabled id="is_auto_update_enabled" :label="__('settings.automatic_updates')"
                            :helper="__('settings.controlled_by_the_autoupdate_environment_variable')" :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                    @else
                        <x-forms.listbox id="is_auto_update_enabled" :label="__('settings.automatic_updates')"
                            onChange="instantSave" :options="[
                                ['value' => true, 'label' => __('common.enabled')],
                                ['value' => false, 'label' => __('common.disabled')],
                            ]" />
                    @endif

                    @if (is_null(config('constants.coolify.autoupdate', null)) && $is_auto_update_enabled)
                        <x-forms.input required id="auto_update_frequency" :label="__('settings.update_frequency')"
                            placeholder="0 0 * * *"
                            :helper="__('settings.cron_expression_or_preset_for_installing')" />
                    @else
                        <x-forms.input :label="__('settings.update_frequency')" disabled :placeholder="__('common.disabled')" />
                    @endif
                </div>
            </x-application.settings-section>

            @if ($postgres)
                <x-application.settings-section :title="__('settings.instance_database')"
                    :helper="__('settings.the_postgresql_database_that_stores_the')">
                    <div class="flex flex-col gap-4">
                        <div class="grid gap-4 lg:grid-cols-2">
                            <x-forms.input :label="__('settings.postgresql_version')" readonly :value="$postgres['version']" />
                            @if ($postgres['supportedUntil'])
                                <x-forms.input :label="__('settings.supported_until')" readonly :value="$postgres['supportedUntil']" />
                            @endif
                        </div>
                        @if ($postgres['upgrade'])
                            <x-callout :type="$postgres['isSupportEnding'] ? 'warning' : 'info'"
                                title="PostgreSQL {{ $postgres['upgrade']['major'] }} is available">
                                @if ($postgres['isSupportEnding'])
                                    {{ __('settings.your_version_gets_no_security_fixes', ['postgres' => $postgres['supportedUntil']]) }}
                                @else
                                    {{ __('settings.the_upgrade_is_optional') }}
                                @endif
                                {{ __('settings.the_upgrade_runs_in_the_terminal') }}
                                <a href="https://coolify.io/docs/core/instance-management/update-coolify-database"
                                    class="font-medium underline" target="_blank" rel="noopener noreferrer">{{ __('common.upgrade_guide') }}</a>.
                            </x-callout>
                            <x-forms.copy-input :label="__('settings.run_as_root_on_the_coolify')"
                                :text="$postgres['upgrade']['command']" />
                        @endif
                    </div>
                </x-application.settings-section>
            @endif
        </form>
    </x-settings.layout>
</div>
