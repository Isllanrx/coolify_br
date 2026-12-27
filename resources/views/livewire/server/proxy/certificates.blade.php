@php use App\Enums\ProxyTypes; @endphp

<div class="application-settings-form flex w-full flex-col gap-6">
    @if ($server->hasPendingProxyConfiguration())
        <x-callout type="warning" :title="__('server.restart_required')">
            {{ __('server.restart_the_proxy_to_apply_tls') }}
        </x-callout>
    @endif
    @if ($server->proxyType() === ProxyTypes::TRAEFIK->value && $server->proxyRequestsP384Certificates() === false)
        <x-callout type="warning" :title="__('server.request_p_384_certificates')">
            {{ __('server.to_renew_certificates_as_p_384') }}
            <a class="font-medium underline" href="{{ route('server.proxy', ['server_uuid' => $server->uuid]) }}" {{ wireNavigate() }}>{{ __('common.proxy') }}</a>
            page.
        </x-callout>
    @endif
    @if ($server->proxyType() === ProxyTypes::TRAEFIK->value)
        <x-application.settings-section id="server-proxy-certificates-section" :title="__('server.tls_certificates_2')"
            x-init="$wire.loadTraefikCertificates()"
            :helper="__('server.review_certificates_stored_in_traefiks_acme')">
            <x-slot:actions>
                @php $unusedCertificates = collect($traefikCertificates)->where('in_use', false); @endphp
                @if ($unusedCertificates->isNotEmpty())
                    @can('update', $server)
                        <x-modal-confirmation :title="__('server.delete_unused_tls_certificates')" isErrorButton
                            buttonTitle="Delete unused ({{ $unusedCertificates->count() }})"
                            submitAction="deleteUnusedTraefikCertificates"
                            :actions="[
                                'Save the current acme.json as a backup that you can restore below.',
                                'Delete '.$unusedCertificates->count().' certificates that no route and no resource on this server uses: '.$unusedCertificates->pluck('main_domain')->implode(', ').'.',
                            ]"
                            warningMessage="The proxy keeps using the certificates until you restart it. If a route still uses a domain, Traefik requests a new certificate after the restart. You can restore the backup below to undo this."
                            step2ButtonText="Delete Certificates"
                            :confirmWithPassword="false"
                            :confirmWithText="false" />
                    @endcan
                @endif
                <x-forms.button type="button" wire:click="loadTraefikCertificates"
                    wire:loading.attr="disabled" wire:target="loadTraefikCertificates">
                    {{ __('common.refresh') }}
                </x-forms.button>
            </x-slot:actions>

            <div wire:loading.block wire:target="loadTraefikCertificates"
                class="hidden overflow-hidden rounded-lg ring-1 ring-neutral-200 dark:ring-white/[0.08]">
                <x-skeleton.table flush :rows="4" />
            </div>

            <div wire:loading.remove wire:target="loadTraefikCertificates">
                @if ($traefikCertificatesLoaded && count($traefikCertificates) === 0)
                    <x-empty size="sm" :title="__('server.no_tls_certificates_found')"
                        :description="__('server.traefiks_acme_storage_does_not_contain')"
                        icon-name="shield-star" />
                @elseif (count($traefikCertificates) > 0)
                    <div class="overflow-hidden rounded-lg ring-1 ring-neutral-200 dark:ring-white/[0.08]">
                        <div class="overflow-x-auto">
                            <table class="w-full min-w-3xl">
                                <thead>
                                    <tr>
                                        <th>{{ __('common.domain') }}</th>
                                        <th>{{ __('server.resolver') }}</th>
                                        <th>{{ __('server.alternative_names') }}</th>
                                        <th>{{ __('server.key') }}</th>
                                        <th>{{ __('common.expires') }}</th>
                                        <th class="text-right">{{ __('common.actions') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach ($traefikCertificates as $certificate)
                                        <tr wire:key="traefik-certificate-{{ $certificate['id'] }}">
                                            <td class="font-medium text-neutral-950 dark:text-fg">
                                                <div class="flex flex-col items-start gap-1">
                                                    {{ $certificate['main_domain'] }}
                                                    @if (($certificate['in_use'] ?? null) === false)
                                                        <x-status-badge :label="__('common.not_used')" type="warning" size="sm"
                                                            :title="__('server.no_route_and_no_resource_on')" />
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                <span class="font-mono text-xs">{{ $certificate['resolver'] }}</span>
                                                @if ($certificate['store'])
                                                    <span class="text-xs text-neutral-500 dark:text-fg-dim">
                                                        ({{ $certificate['store'] }})
                                                    </span>
                                                @endif
                                            </td>
                                            <td>
                                                @if (count($certificate['sans']) > 0)
                                                    <div class="flex max-w-md flex-wrap gap-1">
                                                        @foreach ($certificate['sans'] as $domain)
                                                            <span
                                                                class="rounded bg-neutral-100 px-1.5 py-0.5 font-mono text-xs text-neutral-700 dark:bg-white/[0.06] dark:text-fg-dim">
                                                                {{ $domain }}
                                                            </span>
                                                        @endforeach
                                                    </div>
                                                @else
                                                    <span class="text-neutral-500 dark:text-fg-dim">{{ __('common.none') }}</span>
                                                @endif
                                            </td>
                                            <td>
                                                <div class="flex flex-col items-start gap-1">
                                                    <span class="font-mono text-xs">{{ $certificate['key_type'] ?? 'Unknown' }}</span>
                                                    @if ($this->canRenewAsP384($certificate))
                                                        @can('manageProxy', $server)
                                                            <x-modal-confirmation :title="__('server.renew_as_p_384_2')"
                                                                submitAction="renewAsP384('{{ $certificate['id'] }}')"
                                                                :actions="[
                                                                    'Delete the certificate for '.$certificate['main_domain'].' and restart the proxy, so that Traefik requests a P-384 certificate.',
                                                                    'Restore the old certificate when Let\'s Encrypt does not issue a new one within 5 minutes, for example because of a rate limit.',
                                                                ]"
                                                                warningMessage="Sites on this server are unavailable for a few seconds while the proxy restarts. Until the new certificate arrives, usually within seconds, visitors of this domain get an invalid certificate."
                                                                step2ButtonText="Renew Certificate"
                                                                :confirmWithPassword="false"
                                                                :confirmWithText="false">
                                                                <x-slot:trigger>
                                                                    <button type="button" class="text-xs text-neutral-500 underline hover:text-neutral-950 dark:text-fg-dim dark:hover:text-fg">
                                                                        {{ __('server.renew_as_p_384') }}
                                                                    </button>
                                                                </x-slot:trigger>
                                                            </x-modal-confirmation>
                                                        @endcan
                                                    @endif
                                                </div>
                                            </td>
                                            <td>
                                                {{ $certificate['expires_at'] ?? __('common.unknown') }}
                                            </td>
                                            <td>
                                                @can('update', $server)
                                                    <div class="flex justify-end">
                                                        <x-modal-confirmation :title="__('server.delete_tls_certificate')"
                                                            submitAction="deleteTraefikCertificate({{ $certificate['id'] }})"
                                                            :actions="[
                                                                __('server.save_the_current_acme_json_as'),
                                                                __('server.delete_the_certificate_for_domain_from', ['domain' => $certificate['main_domain']]),
                                                            ]"
                                                            :warningMessage="__('server.the_proxy_keeps_using_the_certificate')"
                                                            confirmationText="{{ $certificate['main_domain'] }}"
                                                            :confirmationLabel="__('server.confirm_by_entering_the_domain')"
                                                            :shortConfirmationLabel="__('common.domain')"
                                                            :step2ButtonText="__('server.delete_certificate')"
                                                            :confirmWithPassword="false"
                                                            :confirmWithText="true">
                                                            <x-slot:trigger>
                                                                <button type="button"
                                                                    class="icon-button shrink-0 text-red-500 hover:text-red-600 dark:text-red-400 dark:hover:text-red-300"
                                                                    title="{{ __('server.delete_certificate_2') }}" aria-label="Delete certificate for {{ $certificate['main_domain'] }}">
                                                                    <x-reicon name="trash" class="size-3.5" />
                                                                </button>
                                                            </x-slot:trigger>
                                                        </x-modal-confirmation>
                                                    </div>
                                                @endcan
                                            </td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </div>
                @endif

                @can('manageProxy', $server)
                    @if (count($traefikAcmeBackups) > 0)
                        <div class="mt-6 flex flex-col gap-2">
                            <div>
                                <h4 class="text-sm font-medium text-neutral-950 dark:text-fg">{{ __('server.acme_json_backups') }}</h4>
                                <p class="mt-1 text-xs text-neutral-500 dark:text-fg-dim">
                                    {{ __('server.coolify_saves_a_copy_of_acme') }} {{ \App\Actions\Proxy\ListTraefikAcmeBackups::KEEP }} copies.
                                </p>
                            </div>
                            <div class="overflow-hidden rounded-lg ring-1 ring-neutral-200 dark:ring-white/[0.08]">
                                <div class="overflow-x-auto">
                                    <table class="w-full min-w-2xl">
                                        <thead>
                                            <tr>
                                                <th>{{ __('common.backup') }}</th>
                                                <th>{{ __('common.created') }}</th>
                                                <th>{{ __('common.size') }}</th>
                                                <th class="text-right">{{ __('common.actions') }}</th>
                                            </tr>
                                        </thead>
                                        <tbody>
                                            @foreach ($traefikAcmeBackups as $backup)
                                                <tr wire:key="traefik-acme-backup-{{ $backup['name'] }}">
                                                    <td class="font-mono text-xs text-neutral-950 dark:text-fg">
                                                        {{ $backup['name'] }}
                                                    </td>
                                                    <td>{{ $backup['created_at'] }}</td>
                                                    <td>{{ formatBytes($backup['size']) }}</td>
                                                    <td>
                                                        <div class="flex justify-end">
                                                            <x-table.row-actions :label="__('common.backup_actions')">
                                                                <x-modal-confirmation :title="__('server.restore_acme_json_backup')"
                                                                    buttonFullWidth
                                                                    submitAction="restoreTraefikAcmeBackup('{{ $backup['name'] }}')"
                                                                    :checkboxes="[
                                                                        ['id' => 'restartProxyAfterAcmeRestore', 'label' => __('server.restart_the_proxy_now_sites_on')],
                                                                    ]"
                                                                    :actions="[
                                                                        __('server.save_the_current_acme_json_as_a'),
                                                                        __('server.replace_acme_json_with_the_backup', ['date' => $backup['created_at']]),
                                                                    ]"
                                                                    :warningMessage="__('server.until_the_proxy_restarts_it_keeps')"
                                                                    :step2ButtonText="__('server.restore_backup')"
                                                                    :confirmWithPassword="false"
                                                                    :confirmWithText="false">
                                                                    <x-slot:trigger>
                                                                        <x-table.row-action>{{ __('common.restore') }}</x-table.row-action>
                                                                    </x-slot:trigger>
                                                                </x-modal-confirmation>
                                                                <x-slot:danger>
                                                                    <x-modal-confirmation :title="__('server.delete_acme_json_backup')"
                                                                        buttonFullWidth
                                                                        submitAction="deleteTraefikAcmeBackup('{{ $backup['name'] }}')"
                                                                        :actions="[__('server.delete_the_backup_name', ['name' => $backup['name']])]"
                                                                        :step2ButtonText="__('server.delete_backup')"
                                                                        :confirmWithPassword="false"
                                                                        :confirmWithText="false">
                                                                        <x-slot:trigger>
                                                                            <x-table.row-action>{{ __('common.delete') }}</x-table.row-action>
                                                                        </x-slot:trigger>
                                                                    </x-modal-confirmation>
                                                                </x-slot:danger>
                                                            </x-table.row-actions>
                                                        </div>
                                                    </td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                </div>
                            </div>
                        </div>
                    @endif
                @endcan
            </div>
        </x-application.settings-section>
    @endif

</div>
