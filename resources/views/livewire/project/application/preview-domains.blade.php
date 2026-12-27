<div class="domains-overview-container flex flex-col gap-3" x-data="{
        editOpen: false,
        domainSearch: '',
        editingDomainBaseline: null,
        get hasAddressChanges() {
            return this.editOpen && this.editingDomainBaseline !== null
                && JSON.stringify($wire.editingDomainParts) !== this.editingDomainBaseline
                && !$wire.showPortWarningModal;
        },
        editingServiceLabel: '',
        openEditDomain(index, domain, parts, service) {
            if (index !== undefined) {
                $wire.set('editingIndex', index, false);
                $wire.set('editingDomainParts', parts, false);
            }
            this.editingServiceLabel = service || '';
            this.editingDomainBaseline = JSON.stringify($wire.editingDomainParts);
            this.editOpen = true;
            this.$nextTick(() => this.$refs.editForm.querySelector('input[required]')?.focus());
        },
        closeEditDomain(discardDraft = true) {
            this.editOpen = false;
            this.editingDomainBaseline = null;
            if (discardDraft) this.$wire.cancelEdit();
        },
        matchesDomainSearch(value) { return !this.domainSearch.trim() || value.toLowerCase().includes(this.domainSearch.trim().toLowerCase()); },
    }"
    @open-preview-domain-edit.window="if ($event.detail.previewId === {{ $preview->id }}) openEditDomain()"
    @close-preview-domain-edit.window="if ($event.detail.previewId === {{ $preview->id }}) closeEditDomain(false)"
    @keydown.escape.window="if (editOpen && !$wire.showPortWarningModal) closeEditDomain()">
    @if (collect($domainRows)->contains(fn ($row) => $row['dns_status'] === 'checking'))
        <div class="hidden" wire:poll.2000ms="pollDnsChecks" aria-hidden="true"></div>
    @endif
    <div class="flex flex-wrap items-center gap-2">
        <p class="min-w-0 flex-1 truncate text-[13px] text-neutral-500 dark:text-fg-dim">
            {{ count($domainRows) === 1 ? __('application.count_domain', ['count' => 1]) : __('application.count_domains', ['count' => count($domainRows)]) }}
        </p>
        @if (count($domainRows) > 0)
            <input type="search" x-model="domainSearch" aria-label="{{ __('application.search_preview_domains') }}"
                class="input h-8! w-full sm:w-64!" placeholder="{{ __('common.search_services_or_domains') }}" />
        @endif
        @can('update', $preview->application)
            @if (count($domainRows) > 0)
                <x-forms.button wire:click="checkAllDns" :showLoadingIndicator="false" wire:loading.attr="disabled" wire:target="checkAllDns,checkDomainDns">
                    <x-reicon name="refresh" class="size-3.5" />
                    {{ __('common.check_all_dns') }}
                </x-forms.button>
            @endif
            <x-modal-input :title="__('common.add_domain')" :closeOutside="false" :wireIgnore="false"
                canGate="update" :canResource="$preview->application"
                @close-preview-domain-add.window="if ($event.detail.previewId === {{ $preview->id }}) modalOpen = false">
                <x-slot:content>
                    <button type="button" class="button button-highlighted">
                        <x-reicon name="plus" class="size-3.5" />
                        {{ __('common.add_domain') }}
                    </button>
                </x-slot:content>
                <form wire:submit="addDomain" class="application-settings-form flex flex-col gap-4">
                    @if ($isCompose && count($composeServices) > 0)
                        <x-forms.listbox id="newDomainService" htmlId="{{ $this->getId() }}-newDomainService" :label="__('common.service')" required
                            :options="collect($composeServices)->map(fn ($service) => ['value' => $service, 'label' => $service])->all()" />
                    @endif
                    <x-forms.domain-input id="newDomainParts" />

                    <div class="flex flex-wrap items-center justify-between gap-2 pt-2">
                        <x-forms.button type="button" wire:click="generateDomain">{{ __('common.generate_domain') }}</x-forms.button>
                        <x-forms.button type="submit" isHighlighted>{{ __('common.save') }}</x-forms.button>
                    </div>
                </form>
            </x-modal-input>
        @endcan
    </div>

    @if (count($domainRows) === 0)
        <div class="application-settings-section-body">
            <x-empty size="sm" :title="__('common.no_domains_configured')"
                :description="__('application.add_a_domain_or_generate_one')" icon-name="globe" />
        </div>
    @else
        <div class="application-settings-section-body is-flush overflow-visible">
            <div class="data-table-header service-domains-overview-grid">
                <span>{{ __('common.domain') }}</span>
                <span>{{ __('common.protocol_redirect') }}</span>
                <span>{{ __('common.domain_redirect') }}</span>
                <span>{{ __('common.internal_port') }}</span>
                <span>{{ __('common.search_indexing') }}</span>
                <span>{{ __('common.dns_status') }}</span>
                <span class="text-right">{{ __('common.actions') }}</span>
            </div>
            @foreach (collect($domainRows)->groupBy(fn ($row) => $row['service'] ?? '', preserveKeys: true) as $serviceName => $rows)
                @if ($isCompose)
                    <div wire:key="preview-domain-service-{{ md5($serviceName) }}"
                        x-show="matchesDomainSearch(@js($serviceName.' '.$rows->pluck('url')->implode(' ')))"
                        class="border-b border-neutral-200 bg-neutral-50 px-4 py-3 text-sm font-medium dark:border-white/10 dark:bg-white/[0.04]">{{ $serviceName }}</div>
                @endif
                @foreach ($rows as $index => $row)
                    @php
                        $dnsType = match ($row['dns_status']) {
                            'ok' => 'success',
                            'failed' => 'error',
                            'skipped' => 'warning',
                            default => 'neutral',
                        };
                        $dnsLabel = match ($row['dns_status']) {
                            'ok' => __('common.dns_matches'),
                            'failed' => __('common.dns_mismatch'),
                            'skipped' => __('common.dns_skipped'),
                            'checking' => __('common.checking_dns_2'),
                            'pending' => __('common.not_checked'),
                            default => __('common.dns_unknown'),
                        };
                        $domainKey = hash('sha256', $row['url'].'|'.($row['service'] ?? ''));
                        $editingParts = \App\Support\DomainUrlParts::split($row['url']);
                        if ($row['has_port_override'] ?? false) {
                            $editingParts['port'] = (string) $row['internal_port'];
                        }
                    @endphp
                    <div wire:key="preview-domain-{{ md5(($row['service'] ?? '') . $row['url']) }}" x-show="matchesDomainSearch(@js(($row['service'] ?? '').' '.$row['url']))" class="env-table-item">
                        <div class="data-table-row service-domains-overview-grid">
                            <div class="flex min-w-0 flex-col gap-1">
                                <div class="flex min-w-0 items-center gap-2">
                                    <x-reicon name="globe" class="size-4 shrink-0 text-neutral-400 dark:text-fg-faint" />
                                    <a href="{{ getFqdnWithoutPort($row['url']) }}" target="_blank" rel="noopener noreferrer"
                                        class="min-w-0 flex-1 truncate text-[13px] text-black underline decoration-neutral-300 underline-offset-2 hover:decoration-coollabs sm:truncate dark:text-fg dark:decoration-white/20 dark:hover:decoration-brand-light"
                                        title="{{ getFqdnWithoutPort($row['url']) }}">{{ getFqdnWithoutPort($row['url']) }}</a>
                                </div>
                            </div>
                            <div class="service-domain-detail" title="{{ __('common.protocol_redirect') }}">
                                <span class="service-domain-detail-label">{{ __('common.protocol_redirect') }}</span>
                                <span>{{ str_starts_with($row['url'], 'https://') && $preview->application->isForceHttpsEnabled() ? __('common.http_https') : __('common.disabled') }}</span>
                            </div>
                            <div class="service-domain-detail" title="{{ __('common.domain_redirect') }}">
                                <span class="service-domain-detail-label">{{ __('common.domain_redirect') }}</span>
                                <span>{{ match (($row['redirect'] ?? 'both')) { 'www' => __('common.non_www_www'), 'non-www' => __('common.www_non_www'), default => __('common.disabled') } }}</span>
                            </div>
                            <div class="service-domain-detail"
                                title="{{ ($row['has_port_override'] ?? false) ? __('common.custom_internal_port_for_this_domain') : __('application.inherited_from_the_application_or_compose') }}">
                                <span class="service-domain-detail-label">{{ __('common.internal_port') }}</span>
                                @if (filled($row['internal_port'] ?? null))
                                    <span aria-label="{{ __('common.internal_port_internal_port', ['internal_port' => $row['internal_port']]) }}">{{ $row['internal_port'] }}</span>
                                @else
                                    <span role="img" aria-label="{{ __('application.no_internal_port') }}" title="{{ __('application.no_internal_port_set_ports_exposes') }}" class="text-red-500 dark:text-red-400">
                                        <x-reicon name="alert-triangle" class="size-4" />
                                    </span>
                                @endif
                            </div>
                            <div class="service-domain-detail">
                                <span class="service-domain-detail-label">{{ __('common.search_indexing') }}</span>
                                <span role="img" aria-label="{{ __('common.search_indexing_blocked') }}"
                                    title="{{ __('common.search_indexing_blocked') }}">
                                    <x-reicon name="x" class="size-4" />
                                </span>
                            </div>

                            <div class="service-domain-mobile-summary" aria-label="{{ __('common.domain_routing_summary') }}">
                                @if (str_starts_with($row['url'], 'https://') && $preview->application->isForceHttpsEnabled())
                                    <span>{{ __('common.http_https') }}</span>
                                @endif
                                @if (in_array($row['redirect'] ?? 'both', ['www', 'non-www'], true))
                                    <span>{{ ($row['redirect'] ?? 'both') === 'www' ? __('common.non_www_www') : __('common.www_non_www') }}</span>
                                @elseif (! str_starts_with($row['url'], 'https://') || ! $preview->application->isForceHttpsEnabled())
                                    <span>{{ __('common.no_redirects') }}</span>
                                @endif
                                <span>{{ __('common.port') }} {{ $row['internal_port'] ?? __('common.missing') }}</span>
                                <span>{{ __('common.noindex') }}</span>
                            </div>

                            <div class="service-domain-dns flex min-w-0 items-center">
                                @if ($row['dns_status'] === 'checking')
                                    <x-status-badge dynamic :title="$row['dns_message']">
                                        <x-loading compact :aria-label="__('common.checking_dns')" />
                                        <span class="truncate">{{ __('common.checking_dns_2') }}</span>
                                    </x-status-badge>
                                @else
                                    <x-status-badge :status="$dnsLabel" :type="$dnsType" :title="$row['dns_message']" />
                                @endif
                            </div>
                            <div class="service-domain-actions flex items-center justify-end gap-1">
                                @can('update', $preview->application)
                                    <x-table.row-actions :label="__('common.domain_actions')">
                                        <x-table.row-action wire:click="checkDomainDns({{ $index }})"
                                            wire:loading.attr="disabled"
                                            wire:target="checkDomainDns({{ $index }}),checkAllDns">
                                            {{ __('common.check_dns') }}
                                        </x-table.row-action>
                                        <x-table.row-action
                                            x-on:click="openEditDomain({{ \Illuminate\Support\Js::from($index) }}, {{ \Illuminate\Support\Js::from($row['url']) }}, {{ \Illuminate\Support\Js::from($editingParts) }}, {{ \Illuminate\Support\Js::from($row['service']) }})"
                                            aria-label="Edit {{ getFqdnWithoutPort($row['url']) }}">
                                            {{ __('common.edit') }}
                                        </x-table.row-action>
                                        <x-slot:danger>
                                            <x-modal-confirmation buttonFullWidth :title="__('common.remove_domain')"
                                                :buttonTitle="__('common.remove')" isErrorButton
                                                submitAction="removeDomainByKey({{ $domainKey }})"
                                                :actions="[
                                                    __('application.this_domain_will_be_removed_from'),
                                                    __('application.redeploy_the_preview_to_apply_proxy'),
                                                ]"
                                                :confirmWithPassword="false" :confirmWithText="false"
                                                step2ButtonText="Remove domain">
                                                <x-slot:trigger>
                                                    <x-table.row-action>{{ __('common.delete') }}</x-table.row-action>
                                                </x-slot:trigger>
                                            </x-modal-confirmation>
                                        </x-slot:danger>
                                    </x-table.row-actions>
                                @endcan
                            </div>
                        </div>
                    </div>
                @endforeach
            @endforeach
            <div x-cloak x-show="domainSearch.trim() && !@js(collect($domainRows)->map(fn ($row) => ($row['service'] ?? '').' '.$row['url'])->values()).some(value => matchesDomainSearch(value))" class="px-4 py-8">
                <x-empty size="sm" :title="__('common.no_domains_found')" :description="__('common.no_service_or_domain_matches_your')" icon-name="search" />
            </div>
        </div>
    @endif

    <template x-teleport="body">
        <div x-show="editOpen" x-cloak class="fixed inset-0 z-99 overflow-y-auto">
            <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]" @click="closeEditDomain()"></div>
            <div class="relative flex min-h-full items-center justify-center p-4">
                <div x-show="editOpen" x-trap.inert.noscroll="editOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-domain-settings-title"
                    data-preview-domain-dialog class="application-settings-form application-settings-section relative w-full max-w-3xl">
                    <header>
                        <h3 id="{{ $this->getId() }}-domain-settings-title">{{ __('common.domain_settings') }}</h3>
                        <button type="button" @click="closeEditDomain()" class="icon-button" aria-label="{{ __('common.close') }}">
                            <x-reicon name="x" class="size-4" />
                        </button>
                    </header>
                    <div class="application-settings-section-body">
                        <form x-ref="editForm" wire:submit="updateDomain" class="flex flex-col gap-4">
                            <div x-show="editingServiceLabel" x-cloak>
                                <div class="mb-1.5 flex h-4 items-center">
                                    <label for="{{ $this->getId() }}-service" class="mb-0! leading-4">{{ __('common.service') }}</label>
                                </div>
                                <input id="{{ $this->getId() }}-service" type="text" class="input" readonly x-bind:value="editingServiceLabel" />
                            </div>
                            <x-forms.domain-input id="editingDomainParts" />
                            <div class="grid grid-cols-1 gap-4 border-t border-neutral-200 pt-4 sm:grid-cols-2 dark:border-white/10">
                                <x-forms.listbox id="preview-domain-indexing-{{ $preview->id }}" :label="__('common.search_engine_indexing')"
                                    :wire="false" value="noindex" disabled
                                    :helper="__('application.preview_deployments_are_always_excluded_from')"
                                    :options="[['value' => 'noindex', 'label' => __('common.noindex')]]" />
                                <x-forms.listbox id="preview-domain-direction-{{ $preview->id }}" :label="__('common.www_redirect')"
                                    :wire="false" :value="$editingIndex !== null ? ($domainRows[$editingIndex]['redirect'] ?? 'both') : 'both'" disabled
                                    :helper="__('application.read_only_preview_routing_configuration')"
                                    :options="[
                                        ['value' => 'both', 'label' => __('common.no_redirect')],
                                        ['value' => 'www', 'label' => __('common.redirect_to_www')],
                                        ['value' => 'non-www', 'label' => __('common.redirect_to_non_www')],
                                    ]" />
                            </div>
                            <div class="flex flex-wrap items-center justify-between gap-2 border-t border-neutral-200 pt-4 dark:border-white/10">
                                <x-forms.button type="button" wire:click="regenerateEditingDomain">{{ __('common.regenerate_hostname') }}</x-forms.button>
                                <x-forms.button type="submit" isHighlighted>{{ __('common.save') }}</x-forms.button>
                            </div>
                        </form>
                    </div>
                </div>
            </div>
        </div>
    </template>

    @if ($showPortWarningModal)
        <div x-data="{ modalOpen: true }"
            @keydown.escape.window="modalOpen = false; $wire.call('cancelUseUnknownPort')"
            class="relative z-40">
            <template x-teleport="body">
                <div x-show="modalOpen"
                    class="fixed inset-0 z-99 flex min-h-full items-center justify-center overflow-y-auto p-4" x-cloak>
                    <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]"></div>
                    <div x-show="modalOpen" x-trap.inert.noscroll="modalOpen" role="dialog" aria-modal="true" aria-labelledby="{{ $this->getId() }}-use-a-different-port-title"
                        class="application-settings-form application-settings-section relative w-full lg:min-w-[36rem] lg:max-w-2xl"
                        style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                        <header>
                            <h3 id="{{ $this->getId() }}-use-a-different-port-title">{{ __('common.use_a_different_port') }}</h3>
                            <button type="button"
                                @click="modalOpen = false; $wire.call('cancelUseUnknownPort')"
                                class="icon-button" aria-label="{{ __('common.close') }}">
                                <x-reicon name="x" class="size-4" />
                            </button>
                        </header>
                        <div class="application-settings-section-body">
                            <x-callout type="warning" :title="__('application.unrecognized_internal_port')" class="mb-4">
                                {{ __('common.port') }} <strong>{{ $unrecognizedPort }}</strong> {{ __('application.is_not_listed_in_ports_exposes') }}
                            </x-callout>

                            <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                                <x-forms.button type="button" canGate="update" :canResource="$preview->application"
                                    @click="modalOpen = false; $wire.call('cancelUseUnknownPort')">
                                    {{ __('common.cancel') }}
                                </x-forms.button>
                                <x-forms.button type="button" wire:click="confirmUseUnknownPort" canGate="update"
                                    :canResource="$preview->application"
                                    @click="modalOpen = false" isError>
                                    {{ __('application.use_this_port_anyway') }}
                                </x-forms.button>
                            </div>
                        </div>
                    </div>
                </div>
            </template>
        </div>
    @endif
</div>
