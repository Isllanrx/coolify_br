{{-- All SMTP settings: the named servers and the fields of the server in use, in groups.
     The Add server modal also offers the SMTP templates. Used on the transactional email and email
     notification pages (components with ManagesSmtpServers). Put it inside a grid with three columns. --}}
<div class="flex flex-col gap-3 lg:col-span-3">
    @if ($isNewSmtpServer)
        <x-callout type="info" title="New SMTP server: {{ $smtpServerName }}">
            {{ __('common.enter_the_settings_then_save_the', ['smtp_server_name' => $settings->smtpServerName()]) }}
            <div class="mt-2">
                <button type="button" class="button" wire:click="cancelNewSmtpServer">{{ __('common.cancel') }}</button>
            </div>
        </x-callout>
    @else
        <div class="flex flex-wrap items-end gap-2">
            <div class="w-full sm:w-72">
                <x-forms.listbox canGate="update" :canResource="$settings" id="selectedSmtpServer" :label="__('common.smtp_server')"
                    onChange="switchSmtpServer" :onChangeArgs="[]"
                    :disabled="!auth()->user()->can('update', $settings)" :options="$this->smtpServerOptions()" />
            </div>
            @can('update', $settings)
                <x-modal-input :title="__('common.rename_smtp_server')">
                    <x-slot:content>
                        {{-- Set the name in the browser: a request would redraw the input and take its focus. --}}
                        <button type="button" class="icon-button mb-0.5" title="{{ __('common.rename_server') }}"
                            aria-label="Rename SMTP server {{ $settings->smtpServerName() }}"
                            x-on:click="$wire.renamedSmtpServerName = @js($settings->smtpServerName())">
                            <x-reicon name="edit" class="size-3.5" />
                        </button>
                    </x-slot:content>
                    <form wire:submit.prevent="renameSmtpServer" class="application-settings-form flex flex-col gap-4">
                        <x-forms.input id="renamedSmtpServerName" :label="__('common.name')" required
                            :helper="__('common.name_to_find_this_server_in')" />
                        <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                            <button type="submit" class="button button-highlighted" @click="modalOpen=false">
                                {{ __('common.save') }}
                            </button>
                        </div>
                    </form>
                </x-modal-input>
                @if (count($settings->savedSmtpServers()) > 0)
                    {{-- Keyed by the server name, so that the ignored modal shows the server in use after a switch. --}}
                    <x-modal-confirmation wire:key="delete-smtp-server-{{ md5($settings->smtpServerName()) }}"
                        :title="__('common.delete_smtp_server')" submitAction="deleteSmtpServer"
                        :actions="['The SMTP server ' . $settings->smtpServerName() . ' is deleted. Coolify then uses the next server in the list.']"
                        :confirmWithText="false" :confirmWithPassword="false"
                        step2ButtonText="Delete server">
                        <x-slot:trigger>
                            <button type="button"
                                class="icon-button mb-0.5 text-red-500 hover:text-red-600 dark:text-red-400 dark:hover:text-red-300"
                                title="{{ __('common.delete_server') }}" aria-label="Delete SMTP server {{ $settings->smtpServerName() }}">
                                <x-reicon name="trash" class="size-3.5" />
                            </button>
                        </x-slot:trigger>
                    </x-modal-confirmation>
                @endif
                <x-modal-input :title="__('common.add_smtp_server')">
                    <x-slot:content>
                        <button type="button" class="button ml-2">
                            <x-reicon name="plus" class="size-3.5" />
                            {{ __('common.add_server') }}
                        </button>
                    </x-slot:content>
                    <form wire:submit.prevent="addSmtpServer" class="application-settings-form flex flex-col gap-4">
                        <x-forms.input id="newSmtpServerName" :label="__('common.name')" :placeholder="__('common.postshiba_production')"
                            :helper="__('common.name_to_find_this_server_in')" required />
                        <x-forms.listbox id="newSmtpServerTemplate" :label="__('common.template')" :placeholder="__('common.none_enter_the_settings_yourself')"
                            :helper="__('common.fills_in_the_host_port_and')"
                            :options="\App\Support\SmtpPresets::options()" />
                        <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                            <button type="submit" class="button button-highlighted" @click="modalOpen=false">
                                {{ __('common.add_server') }}
                            </button>
                        </div>
                    </form>
                </x-modal-input>
            @endcan
        </div>
    @endif
</div>

@php($smtpGroupClass = 'flex flex-col gap-3 border-t border-neutral-200 pt-4 lg:col-span-3 dark:border-white/[0.08]')
@php($smtpGroupTitleClass = 'text-sm font-semibold text-black dark:text-fg')

<div class="{{ $smtpGroupClass }}">
    <h4 class="{{ $smtpGroupTitleClass }}">{{ __('common.sender') }}</h4>
    <div class="grid gap-4 lg:grid-cols-2">
        <x-forms.input canGate="update" :canResource="$settings" required id="smtpFromName"
            :helper="__('common.name_shown_in_email_from_this')" :label="__('common.from_name')" />
        <x-forms.input canGate="update" :canResource="$settings" required id="smtpFromAddress"
            :helper="__('common.address_used_in_email_from_this')"
            :label="__('common.from_address')" />
    </div>
</div>

<div class="{{ $smtpGroupClass }}">
    <h4 class="{{ $smtpGroupTitleClass }}">{{ __('common.connection') }}</h4>
    <div class="grid gap-4 lg:grid-cols-3">
        <x-forms.input canGate="update" :canResource="$settings" required id="smtpHost"
            placeholder="smtp.mailgun.org" :label="__('common.host')" />
        <x-forms.input canGate="update" :canResource="$settings" required id="smtpPort" type="number"
            placeholder="587" :label="__('common.port')" />
        <x-forms.listbox canGate="update" :canResource="$settings" required id="smtpEncryption" :label="__('common.encryption')"
            :disabled="!auth()->user()->can('update', $settings)" :options="[
                ['value' => 'starttls', 'label' => 'StartTLS'],
                ['value' => 'tls', 'label' => 'TLS / SSL'],
                ['value' => 'none', 'label' => 'None'],
            ]" />
    </div>
</div>

<div class="{{ $smtpGroupClass }}">
    <h4 class="{{ $smtpGroupTitleClass }}">{{ __('common.authentication') }}</h4>
    {{-- Same rule as SmtpPresets::requiresLogin(), so the required marks follow the fields while you type. --}}
    <div class="grid gap-4 lg:grid-cols-2"
        x-data="{ providerHosts: @js(collect(\App\Support\SmtpPresets::PRESETS)->pluck('host')->all()),
            isProviderHost(host) { return this.providerHosts.includes(String(host ?? '').trim().toLowerCase()) } }">
        <x-forms.input canGate="update" :canResource="$settings" id="smtpUsername" :label="__('common.username')"
            :requiredWhen="'isProviderHost($wire.smtpHost)'"
            :helper="__('common.the_smtp_username_from_your_provider')" />
        @can('update', $settings)
            <x-forms.input canGate="update" :canResource="$settings" id="smtpPassword" type="password"
                :label="__('common.password')" autocomplete="new-password"
                :requiredWhen="'isProviderHost($wire.smtpHost) || !! $wire.smtpUsername'"
                :helper="__('common.the_smtp_password_from_your_provider')" />
        @else
            <x-forms.input disabled :label="__('common.password')" value="Hidden (only admins can view)" />
        @endcan
    </div>
</div>

<div class="{{ $smtpGroupClass }}">
    <h4 class="{{ $smtpGroupTitleClass }}">{{ __('common.advanced') }}</h4>
    <div class="grid gap-4 lg:grid-cols-2">
        <x-forms.input canGate="update" :canResource="$settings" id="smtpTimeout" type="number"
            :helper="__('common.maximum_delivery_time_in_seconds')" :label="__('common.timeout')" />
        <x-forms.input canGate="update" :canResource="$settings" id="smtpEhloDomain" placeholder="coolify.example.com"
            :helper="__('common.fully_qualified_domain_sent_in_the')"
            :label="__('common.ehlo_domain')" />
    </div>
</div>
