{{-- DNS menu: check all DNS, Domain Connect (Cloud only + key) and/or generic Type/Name/Value records. --}}
@php
    $domainConnectAvailable = $this->domainConnectAvailable();
    $dnsAuthResource = property_exists($this, 'application') ? $this->application : $this->service;
@endphp

<div x-data="{ dnsEntriesOpen: false }" class="relative" @click.outside="dnsEntriesOpen = false">
    <button type="button" class="button" @click="dnsEntriesOpen = !dnsEntriesOpen" aria-haspopup="menu"
        x-bind:aria-expanded="dnsEntriesOpen" title="{{ __('project.dns_checks_and_records_for_this') }}">
        <x-reicon name="globe" class="size-3.5" />
        {{ __('common.dns') }}
        <span class="inline-flex transition-transform" :class="dnsEntriesOpen && 'rotate-180'">
            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="2"
                stroke="currentColor" class="size-3.5 shrink-0 opacity-60">
                <path stroke-linecap="round" stroke-linejoin="round" d="m8 9 4-4 4 4m0 6-4 4-4-4" />
            </svg>
        </span>
    </button>
    <div x-show="dnsEntriesOpen" x-cloak role="menu" x-transition.origin.top.right
        x-anchor.bottom-end.fixed.offset.4="$el.parentElement"
        class="listbox-panel z-[90]! w-56! min-w-56!">
        @if ($showCheckAllDns ?? false)
            <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                wire:click="checkAllDns" wire:loading.attr="disabled" wire:target="checkAllDns,checkDomainDns"
                @click="dnsEntriesOpen = false">
                <x-reicon name="refresh" class="size-3.5 shrink-0 opacity-70" />
                {{ __('common.check_all_dns') }}
            </button>
        @endif
        @if ($domainConnectAvailable)
            <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
                wire:click="openCloudflareAutoconfigureModal" @click="dnsEntriesOpen = false">
                <x-reicon name="globe" class="size-3.5 shrink-0 opacity-70" />
                {{ __('project.cloudflare') }}
            </button>
        @endif
        <button type="button" class="listbox-option justify-start! gap-2.5!" role="menuitem"
            wire:click="openManualDnsRecords" @click="dnsEntriesOpen = false">
            <x-reicon name="documentation" class="size-3.5 shrink-0 opacity-70" />
            {{ __('project.manual_records') }}
        </button>
    </div>
</div>

@if ($showCloudflareAutoconfigureModal && $domainConnectAvailable)
    <div x-data="{ modalOpen: @entangle('showCloudflareAutoconfigureModal') }"
        @keydown.escape.window="modalOpen = false; $wire.closeCloudflareAutoconfigureModal()"
        class="relative h-auto w-auto" :class="{ 'z-40': modalOpen }">
        <template x-teleport="body">
            <div x-show="modalOpen" class="fixed inset-0 z-99 overflow-y-auto" x-cloak>
                <div x-show="modalOpen" x-transition:enter="ease-out duration-100"
                    x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                    x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="absolute inset-0 h-full w-full bg-black/50 backdrop-blur-[2px]"
                    @click="modalOpen = false; $wire.closeCloudflareAutoconfigureModal()"></div>
                <div class="relative flex min-h-full items-start justify-center p-4 sm:items-center">
                    <div x-show="modalOpen" x-trap.inert.noscroll="modalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-configure-dns-on-cloudflare-title"
                        x-transition:enter="ease-out duration-100"
                        x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                        x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave="ease-in duration-100"
                        x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                        x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                        class="application-settings-form application-settings-section relative flex w-full max-w-lg flex-col overflow-hidden"
                        style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                        <header class="flex-nowrap!">
                            <h3 id="{{ $this->getId() }}-configure-dns-on-cloudflare-title" class="min-w-0 flex-1 truncate">{{ __('project.configure_dns_on_cloudflare') }}</h3>
                            <button type="button" wire:click="closeCloudflareAutoconfigureModal"
                                class="icon-button shrink-0" aria-label="{{ __('common.close') }}">
                                <x-reicon name="x" class="size-4" />
                            </button>
                        </header>
                        <div class="application-settings-section-body flex flex-col gap-4">
                            @php
                                $cloudflareHosts = $this->allDomainHostnames();
                            @endphp
                            <p class="text-sm leading-6 text-neutral-600 dark:text-fg-dim">
                                {{ __('project.opens_cloudflare_domain_connect_for_every') }}
                            </p>

                            <div>
                                <p class="mb-1.5 text-sm font-medium text-black dark:text-white">{{ __('common.domains') }}</p>
                                <ul
                                    class="max-h-40 space-y-1 overflow-y-auto rounded-md border border-neutral-200 bg-neutral-50 px-3 py-2 font-mono text-[13px] text-black dark:border-coolgray-300 dark:bg-coolgray-100 dark:text-fg">
                                    @foreach ($cloudflareHosts as $host)
                                        <li>{{ $host }}</li>
                                    @endforeach
                                </ul>
                            </div>

                            <x-forms.input :label="__('project.server_ip_a_record_target')"
                                value="{{ $this->publicServerIpForDomainConnect() ?: __('common.unavailable') }}" readonly
                                :helper="__('project.this_ip_is_taken_from_the')" />

                            <div class="flex flex-wrap items-center justify-end gap-2 pt-2">
                                <x-forms.button type="button" wire:click="closeCloudflareAutoconfigureModal">
                                    {{ __('common.cancel') }}
                                </x-forms.button>
                                <x-forms.button type="button" wire:click="applyCloudflareAutoconfigure"
                                    isHighlighted>
                                    {{ __('project.open_cloudflare') }}
                                    <x-external-link class="size-3 opacity-70" />
                                </x-forms.button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </template>
    </div>
@endif

{{-- Always mounted so open/close is Alpine-only (no Livewire round-trip). --}}
@php
    $dnsHints = $this->dnsRecordHints();
    $dnsCopyText = $this->dnsRecordsCopyText();
@endphp
<div
    x-data="{
        modalOpen: false,
        openDnsRecords() {
            this.modalOpen = true;
        },
        closeDnsRecords() {
            this.modalOpen = false;
        },
        async recheckDns() {
            this.modalOpen = true;
            try {
                await $wire.recheckDnsRecordsInModal();
            } finally {
                // Re-assert open after Livewire morph may re-init Alpine.
                this.modalOpen = true;
            }
        },
    }"
    @open-dns-records-modal.window="openDnsRecords()"
    class="relative h-auto w-auto" :class="{ 'z-40': modalOpen }"
    @keydown.window.escape="if (modalOpen) { closeDnsRecords() }">
    <template x-teleport="body">
        <div x-show="modalOpen" class="fixed inset-0 z-99 overflow-y-auto" x-cloak>
            <div x-show="modalOpen" x-transition:enter="ease-out duration-100"
                x-transition:enter-start="opacity-0" x-transition:enter-end="opacity-100"
                x-transition:leave="ease-in duration-100" x-transition:leave-start="opacity-100"
                x-transition:leave-end="opacity-0"
                class="absolute inset-0 h-full w-full bg-black/50 backdrop-blur-[2px]"
                @click="closeDnsRecords()"></div>
            <div class="relative flex min-h-full items-start justify-center p-4 sm:items-center">
                <div x-show="modalOpen" x-trap.inert.noscroll="modalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-dns-entries-title"
                    x-transition:enter="ease-out duration-100"
                    x-transition:enter-start="opacity-0 -translate-y-2 sm:scale-95"
                    x-transition:enter-end="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave="ease-in duration-100"
                    x-transition:leave-start="opacity-100 translate-y-0 sm:scale-100"
                    x-transition:leave-end="opacity-0 -translate-y-2 sm:scale-95"
                    class="application-settings-form application-settings-section relative flex w-full max-w-2xl flex-col overflow-hidden"
                    style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                    <header class="flex-nowrap!">
                        <h3 id="{{ $this->getId() }}-dns-entries-title" class="min-w-0 flex-1 truncate">{{ __('project.dns_entries') }}</h3>
                        <button type="button" @click="closeDnsRecords()"
                            class="icon-button shrink-0" aria-label="{{ __('common.close') }}">
                            <x-reicon name="x" class="size-4" />
                        </button>
                    </header>
                    <div class="application-settings-section-body flex flex-col gap-4">
                        <p class="text-sm leading-6 text-neutral-600 dark:text-fg-dim">
                            {{ __('project.hosts_that_still_need_dns_at') }}
                        </p>

                        @if (blank($serverIp) && count($dnsHints) === 0)
                            <x-callout type="warning" :title="__('project.no_server_ip')">
                                {{ __('project.could_not_determine_a_public_ip') }}
                            </x-callout>
                        @elseif (count($dnsHints) === 0)
                            <x-callout type="info" :title="__('project.nothing_to_configure')">
                                {{ __('project.no_pending_dns_entries_all_listed') }}
                            </x-callout>
                        @else
                            @if (collect($dnsProviderProposals)->isNotEmpty() && collect($dnsHints)->contains(fn (array $record): bool => ! \App\Support\DnsRecordHints::isPublicAddress($record['value'])))
                                <x-callout type="warning" :title="__('common.no_public_ip')">
                                    {{ \App\Support\DnsRecordHints::NO_PUBLIC_ADDRESS_MESSAGE }}
                                </x-callout>
                            @endif
                            <div class="overflow-x-auto rounded-md border border-neutral-200 dark:border-coolgray-300">
                                <table class="w-full min-w-[32rem] text-left text-sm">
                                    <thead
                                        class="bg-neutral-50 text-[12px] uppercase tracking-wide text-neutral-500 dark:bg-coolgray-100 dark:text-fg-dim">
                                        <tr>
                                            <th class="px-3 py-2 font-medium">{{ __('common.type') }}</th>
                                            <th class="px-3 py-2 font-medium">{{ __('common.name') }}</th>
                                            <th class="px-3 py-2 font-medium">{{ __('project.value') }}</th>
                                            <th class="px-3 py-2 font-medium"><span class="sr-only">{{ __('common.action') }}</span></th>
                                        </tr>
                                    </thead>
                                    <tbody class="divide-y divide-neutral-200 dark:divide-coolgray-300">
                                        @foreach ($dnsHints as $record)
                                            <tr class="text-[13px] text-black dark:text-fg">
                                                <td class="px-3 py-2.5">{{ $record['type'] }}</td>
                                                <td class="px-3 py-2.5">
                                                    @include('livewire.project.shared.partials.dns-copy-cell', [
                                                        'text' => $record['name'],
                                                        'label' => __('project.copy_name'),
                                                        'break' => true,
                                                    ])
                                                </td>
                                                <td class="px-3 py-2.5">
                                                    @include('livewire.project.shared.partials.dns-copy-cell', [
                                                        'text' => $record['value'],
                                                        'label' => __('project.copy_value'),
                                                        'break' => true,
                                                    ])
                                                </td>
                                                <td class="px-3 py-2.5 text-right">
                                                    @php($recordProviders = \App\Support\DnsRecordHints::isPublicAddress($record['value']) ? collect($dnsProviderProposals)->where('hostname', $record['name'])->where('managed', false) : collect())
                                                    @foreach ($recordProviders as $provider)
                                                        <x-forms.button type="button"
                                                            wire:click="createManagedDnsRecord({{ \Illuminate\Support\Js::from($record['name']) }}, {{ $provider['zone_id'] }}, {{ \Illuminate\Support\Js::from($record['value']) }})"
                                                            wire:target="createManagedDnsRecord"
                                                            canGate="update" :canResource="$dnsAuthResource">
                                                            {{ __('project.add_with') }} {{ $provider['credential'] }}
                                                        </x-forms.button>
                                                    @endforeach
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>

                            @if (filled($dnsCopyText))
                                <div class="flex flex-wrap items-center justify-between gap-2">
                                    <p class="text-[12px] text-neutral-500 dark:text-fg-dim">
                                        {{ count($dnsHints) === 1 ? __('project.count_entry_bind_zone_format', ['count' => count($dnsHints)]) : __('project.count_entries_bind_zone_format', ['count' => count($dnsHints)]) }}
                                    </p>
                                    <button type="button" class="button shrink-0"
                                        title="{{ __('project.copy_as_bind_compatible_zone_file') }}" x-data="copyButton"
                                        @click.prevent="copy(@js($dnsCopyText))">
                                        <span x-text="copied ? @js(__('common.copied')) : @js(__('project.copy_all'))"></span>
                                    </button>
                                </div>
                            @endif
                        @endif

                        <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                            <x-forms.button type="button" @click="recheckDns()"
                                wire:target="recheckDnsRecordsInModal,checkAllDns,checkDomainDns"
                                :title="__('project.recheck_dns')">
                                <x-reicon name="refresh" class="size-3.5" />
                                {{ __('project.recheck') }}
                            </x-forms.button>
                            <x-forms.button type="button" @click="closeDnsRecords()" isHighlighted>
                                {{ __('common.done') }}
                            </x-forms.button>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </template>
</div>
