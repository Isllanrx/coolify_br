<div>
    <x-slot:title>
        {{ __('common.settings') }} | Coolify
    </x-slot>

    <x-settings.layout>
        <form wire:submit="submit" class="application-settings-form flex w-full min-w-0 flex-col gap-6">
            {{-- instance_timezone auto-saves via $wire.set + submit; exclude it so
                 the bar does not flash while the snapshot catches up. --}}
            <x-unsaved-bar action="submit"
                targets="fqdn,instance_name,public_ipv4,public_ipv6,dev_helper_version" />
            <x-application.settings-section :title="__('common.general')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <div @class([
                        'lg:col-span-2' => !str_starts_with(strtolower($fqdn ?? ''), 'https://'),
                    ])>
                        <x-forms.input canGate="update" :canResource="$settings" id="fqdn" :label="__('common.url')"
                            :helper="__('settings.enter_the_full_url_of_the')"
                            placeholder="https://coolify.yourdomain.com" />
                    </div>

                    @if (str_starts_with(strtolower($fqdn ?? ''), 'https://'))
                        <div>
                            <x-forms.listbox canGate="update" :canResource="$settings"
                                id="is_dashboard_force_https_enabled" :label="__('common.redirect_http_to_https')"
                                onChange="submit"
                                :helper="__('common.disable_only_when_cloudflare_tunnel_or')"
                                :options="[
                                    ['value' => true, 'label' => __('common.enabled')],
                                    ['value' => false, 'label' => __('common.disabled')],
                                ]" />
                        </div>
                    @endif

                    <x-forms.input canGate="update" :canResource="$settings" id="instance_name" :label="__('common.name')"
                        :placeholder="__('common.coolify')" :helper="__('settings.custom_name_for_this_coolify_instance')" />

                    {{-- Use a searchable listbox so the label row (h-4) and control height match
                         sibling x-forms.input fields (Name). onChange auto-saves like before. --}}
                    <x-forms.listbox searchable id="instance_timezone" :label="__('settings.instance_timezone')"
                        :helper="__('settings.timezone_used_for_update_checks_and')"
                        :searchPlaceholder="__('common.search_timezones')" :searchEmptyText="__('common.no_matching_timezone')"
                        onChange="submit" :options="collect($this->timezones)->map(fn ($timezone) => [
                            'value' => $timezone,
                            'label' => $timezone,
                        ])->all()" canGate="update" :canResource="$settings" />
                </div>
            </x-application.settings-section>

            <x-application.settings-section :title="__('settings.network_addresses')">
                <x-slot:actions>
                    <x-forms.button canGate="update" :canResource="$settings" type="button"
                        wire:click="detectPublicIps">
                        {{ __('settings.detect') }}
                    </x-forms.button>
                </x-slot:actions>
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-forms.input canGate="update" :canResource="$settings" id="public_ipv4" type="password"
                        :label="__('settings.instance_public_ipv4')"
                        :helper="__('settings.coolify_detects_this_address_on_start')"
                        placeholder="1.2.3.4" autocomplete="new-password" />
                    <x-forms.input canGate="update" :canResource="$settings" id="public_ipv6" type="password"
                        :label="__('settings.instance_public_ipv6')"
                        :helper="__('settings.coolify_detects_this_address_on_start')"
                        placeholder="2001:db8::1" autocomplete="new-password" />
                </div>
            </x-application.settings-section>

            @if (isDev())
                <x-application.settings-section :title="__('settings.development_helper')">
                    <x-forms.input canGate="update" :canResource="$settings" id="dev_helper_version"
                        :label="__('settings.version_override')"
                        :helper="__('settings.override_the_default_coolify_helper_image', ['version' => config('constants.coolify.helper_version')])"
                        placeholder="{{ config('constants.coolify.helper_version') }}" />
                </x-application.settings-section>
            @endif
        </form>

    <x-domain-conflict-modal :conflicts="$domainConflicts" :showModal="$showDomainConflictModal"
        confirmAction="confirmDomainUsage">
        <x-slot:consequences>
            <ul class="mt-2 ml-4 list-disc">
                <li>{{ __('settings.the_coolify_instance_domain_will_conflict') }}</li>
                <li>{{ __('settings.ssl_certificates_might_not_work_correctly') }}</li>
                <li>{{ __('settings.routing_behavior_will_be_unpredictable') }}</li>
                <li>{{ __('settings.you_may_not_be_able_to') }}</li>
            </ul>
        </x-slot:consequences>
    </x-domain-conflict-modal>
    </x-settings.layout>
</div>
