@php use App\Enums\HttpBasicAuthHashAlgorithm; use App\Enums\ProxyTypes; @endphp
<div x-data="{
    initLoadingCompose: $wire.entangle('initLoadingCompose'),
    canUpdate: @js(auth()->user()->can('update', $application)),
    shouldDisable() {
        return this.initLoadingCompose || !this.canUpdate;
    }
}">
    <form wire:submit='submit' class="application-settings-form flex flex-col">
        <x-unsaved-bar action="submit"
            targets="name,description,buildPack,staticImage,baseDirectory,dockerComposeLocation,dockerComposeCustomBuildCommand,dockerComposeCustomStartCommand,watchPaths,dockerfileLocation,dockerfileTargetBuild,publishDirectory,installCommand,buildCommand,startCommand,customNginxConfiguration,dockerfile,dockerRegistryImageName,dockerRegistryImageTag,portsExposes,portsMappings,customNetworkAliases,customDockerRunOptions,customDockerBuildOptions,httpBasicAuthUsername,httpBasicAuthPassword,ipAllowlist,preDeploymentCommand,preDeploymentCommandContainer,postDeploymentCommand,postDeploymentCommandContainer,isContainerLabelReadonlyEnabled,isContainerLabelEscapeEnabled,customLabels" />
        <div class="application-settings-grid flex flex-col gap-6">
            <x-project-config.readonly-notice :resource="$application" />
            @if (app(\App\Services\ProjectConfig\UnlinkedConfigFileHint::class)->shows($application))
                <x-callout type="info" :title="__('application.coolify_json_found_not_linked')">
                    {{ __('application.the_repository_has_a_coolify_json') }}
                </x-callout>
            @endif
            <x-application.settings-section id="application-details-section" :title="__('common.application_details')" :helper="__('application.name_the_application_and_choose_the')" class="application-details-card">
            @if ($buildPack === 'dockercompose' && filled($dockerComposeRaw))
                <x-slot:actions>
                    <x-forms.button canGate="update" :canResource="$application" wire:target='initLoadingCompose'
                        x-on:click="$wire.dispatch('loadCompose', false)">
                        {{ __('application.reload_compose') }}
                    </x-forms.button>
                </x-slot:actions>
            @endif
            <div class="grid gap-4">
                <x-forms.input x-bind:disabled="shouldDisable()" id="name" :label="__('common.name')" required />
                <x-forms.input x-bind:disabled="shouldDisable()" id="description" :label="__('common.description')" />
            </div>

            </x-application.settings-section>

            <x-application.settings-section id="access-section" :title="__('common.access')" :helper="__('application.manage_how_this_application_is_reached')">
            <section id="public-access-section" @class([
                'border-b border-neutral-200 pb-5 dark:border-white/[0.07]' => $buildPack !== 'dockercompose',
            ])>
            <h3 class="mb-3 text-sm font-semibold text-black dark:text-fg">{{ __('common.public_access') }}</h3>
            @php
                $domainCount = 0;
                $primaryDomain = null;
                if ($buildPack === 'dockercompose') {
                    $composeDomains = $application->docker_compose_domains
                        ? json_decode($application->docker_compose_domains, true)
                        : null;
                    if (is_array($composeDomains)) {
                        foreach ($composeDomains as $serviceDomain) {
                            $domainString = data_get($serviceDomain, 'domain');
                            if (filled($domainString)) {
                                $domainCount += countDomains($domainString);
                                $primaryDomain ??= collect(explode(',', $domainString))
                                    ->map(fn ($domain) => trim($domain))
                                    ->first(fn ($domain) => filled($domain));
                            }
                        }
                    }
                } elseif (filled($fqdn)) {
                    $domainCount = countDomains($fqdn);
                    $primaryDomain = collect(explode(',', $fqdn))
                        ->map(fn ($domain) => trim($domain))
                        ->first(fn ($domain) => filled($domain));
                }
                $additionalDomainCount = max(0, $domainCount - 1);
            @endphp
            @php
                $applicationDomainsUrl = route('project.application.domains', [
                    'project_uuid' => $application->environment->project->uuid,
                    'environment_uuid' => $application->environment->uuid,
                    'application_uuid' => $application->uuid,
                ]);
            @endphp
            <div class="group relative flex items-center gap-3 rounded-lg border border-neutral-200 bg-neutral-50/60 px-4 py-3 transition-colors hover:bg-neutral-100 focus-within:ring-2 focus-within:ring-coollabs/40 dark:border-white/[0.07] dark:bg-white/[0.05] dark:hover:bg-white/[0.08] dark:focus-within:ring-brand-light/40">
                <a class="flex min-w-0 flex-1 items-center gap-3 after:absolute after:inset-0 after:content-[''] focus-visible:outline-none"
                    aria-label="{{ $domainCount > 0 ? __('application.manage_application_domains') : __('application.add_an_application_domain') }}"
                    href="{{ $applicationDomainsUrl }}" {{ wireNavigate() }}>
                    <div class="flex size-9 shrink-0 items-center justify-center rounded-md bg-neutral-200/70 text-neutral-600 dark:bg-white/[0.07] dark:text-fg-dim">
                        <x-reicon name="globe" class="size-4" />
                    </div>
                    <div class="min-w-0">
                        <p class="text-sm font-medium text-black dark:text-fg">
                            @if ($primaryDomain)
                                <span class="block truncate">{{ $primaryDomain }}</span>
                            @else
                                {{ __('application.no_public_domain_configured') }}
                            @endif
                        </p>
                        <p class="text-xs text-neutral-500 dark:text-fg-dim">
                            @if ($additionalDomainCount > 0)
                                {{ $additionalDomainCount === 1 ? __('application.count_more_domain', ['count' => $additionalDomainCount]) : __('application.count_more_domains', ['count' => $additionalDomainCount]) }}
                            @elseif ($domainCount === 0)
                                {{ __('application.make_this_application_available_from_a') }}
                            @else
                                {{ __('application.manage_dns_checks_and_redirect_settings') }}
                            @endif
                        </p>
                    </div>
                </a>
                <a class="button relative z-10 ml-auto shrink-0" aria-label="{{ $domainCount > 0 ? __('application.manage_application_domains') : __('application.add_an_application_domain') }}"
                    href="{{ $applicationDomainsUrl }}" {{ wireNavigate() }}>
                    {{ $domainCount > 0 ? __('common.manage_domains') : __('common.add_domain') }}
                    <x-reicon name="arrow-right" class="size-4" />
                </a>
            </div>
            </section>

            @if ($buildPack !== 'dockercompose')
                <x-application.settings-subsection id="security-section" :title="__('common.authentication')" first class="border-b border-neutral-200 py-5 dark:border-white/[0.07]">
                    @if ($application->settings->is_container_label_readonly_enabled == false)
                    <x-empty size="sm" :title="__('application.access_control_is_managed_through_labels')"
                        :description="__('application.authentication_and_ip_allowlists_are_managed')"
                        icon-name="admin">
                        <x-slot:contents>
                            <button type="button" class="button"
                                @click="window.scrollToSettingsSection?.('container-labels-section')">
                                {{ __('application.go_to_container_labels') }}
                            </button>
                        </x-slot:contents>
                    </x-empty>
                    @else
                    <x-forms.listbox id="isHttpBasicAuthEnabled" :label="__('common.method')" onChange="instantSave"
                        :helper="__('application.http_basic_authentication_adds_the_required')"
                        :options="[
                            ['value' => false, 'label' => __('common.none')],
                            ['value' => true, 'label' => __('application.http_basic_authentication')],
                        ]" x-bind:disabled="!canUpdate" />
                    @if ($isHttpBasicAuthEnabled)
                        <div class="mt-5 grid w-full gap-4 border-t border-neutral-200 pt-5 sm:grid-cols-2 dark:border-white/[0.07]">
                            <x-forms.input id="httpBasicAuthUsername" :label="__('common.username')" required
                                x-bind:disabled="!canUpdate" />
                            <x-forms.input id="httpBasicAuthPassword" type="password" :label="__('common.password')" required
                                x-bind:disabled="!canUpdate" />
                        </div>
                        @php
                            $server = $application->destination->server;
                            $supportsArgon2id = $server->caddySupportsArgon2idBasicAuth();
                            $usesArgon2id = $httpBasicAuthHashAlgorithm === HttpBasicAuthHashAlgorithm::ARGON2ID->value;
                        @endphp
                        <div class="mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                            <h3 class="mb-3 text-sm font-semibold text-black dark:text-fg">{{ __('application.password_hashing') }}</h3>
                            <div class="grid w-full gap-4 {{ $usesArgon2id ? 'sm:grid-cols-3' : 'sm:grid-cols-2' }}">
                                <x-forms.listbox id="httpBasicAuthHashAlgorithm" :label="__('application.algorithm')" onChange="instantSave"
                                    :helper="__('application.algorithm_that_hashes_the_password_for')"
                                    :options="[
                                        ['value' => HttpBasicAuthHashAlgorithm::BCRYPT->value, 'label' => 'bcrypt', 'description' => __('application.works_with_every_proxy')],
                                        ['value' => HttpBasicAuthHashAlgorithm::ARGON2ID->value, 'label' => 'Argon2id', 'disabled' => ! $supportsArgon2id, 'description' => match (true) {
                                            $supportsArgon2id => __('application.memory_hard_more_resistant_to_cracking'),
                                            $server->proxyType() === ProxyTypes::CADDY->value => __('application.needs_caddy_2_11_or_newer'),
                                            default => __('application.only_supported_by_the_caddy_proxy'),
                                        }],
                                    ]" x-bind:disabled="!canUpdate" />
                                @if ($usesArgon2id)
                                    <div wire:key="http-basic-auth-argon2id-memory-cost" class="min-w-0">
                                        <x-forms.listbox id="httpBasicAuthArgon2idMemoryCost" :label="__('common.memory')" onChange="instantSave"
                                            :helper="__('application.memory_that_the_proxy_needs_to')"
                                            :options="collect([8, 16, 32, 64, 128, 256])->map(fn (int $mebibytes) => ['value' => $mebibytes * 1024, 'label' => $mebibytes.' MiB'])->all()" x-bind:disabled="!canUpdate" />
                                    </div>
                                    <div wire:key="http-basic-auth-argon2id-time-cost" class="min-w-0">
                                        <x-forms.listbox id="httpBasicAuthArgon2idTimeCost" :label="__('application.iterations')" onChange="instantSave"
                                            :helper="__('application.number_of_passes_over_the_memory')"
                                            :options="collect(range(1, 12))->map(fn (int $iterations) => ['value' => $iterations, 'label' => (string) $iterations])->all()" x-bind:disabled="!canUpdate" />
                                    </div>
                                @else
                                    <div wire:key="http-basic-auth-bcrypt-cost" class="min-w-0">
                                        <x-forms.listbox id="httpBasicAuthBcryptCost" :label="__('application.cost_factor')" onChange="instantSave"
                                            :helper="__('application.each_step_doubles_the_work_to')"
                                            :options="collect(range(4, 14))->map(fn (int $cost) => ['value' => $cost, 'label' => (string) $cost])->all()" x-bind:disabled="!canUpdate" />
                                    </div>
                                @endif
                            </div>
                        </div>
                    @endif
                    <div class="mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                        <x-forms.input id="ipAllowlist" :label="__('application.ip_allowlist')" placeholder="203.0.113.5, 10.0.0.0/8, 2001:db8::/32"
                            helper="Only these IP addresses or CIDR ranges (IPv4 or IPv6, separated by commas or spaces) can reach the application. Other clients get HTTP 403. Leave empty to allow everyone. Redeploy to apply.<br><br>The proxy checks the IP that connects to it. If a CDN or another proxy (for example Cloudflare) is in front of Coolify, restrict access there instead."
                            x-bind:disabled="!canUpdate" />
                    </div>
                    @endif
                </x-application.settings-subsection>
            @endif

            @if ($buildPack !== 'dockercompose')
                <livewire:project.application.internal-access :application="$application"
                    :key="'application-internal-access-'.$application->id" />
            @endif
            </x-application.settings-section>

            <x-application.settings-section id="build-pipeline-section" :title="__('common.build_deploy')" :helper="__('application.how_coolify_builds_the_application_where')">
            @if (!$application->dockerfile && $application->build_pack !== 'dockerimage' && !$application->is_archive_source)
                <div class="application-build-pack-options mb-5 border-b border-neutral-200 pb-5 dark:border-white/[0.07]">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="buildPack" :label="__('application.build_strategy')" live :options="[
                            ['value' => 'railpack', 'label' => 'Railpack'],
                            ['value' => 'nixpacks', 'label' => __('common.nixpacks_deprecated')],
                            ['value' => 'static', 'label' => __('common.static')],
                            ['value' => 'dockerfile', 'label' => 'Dockerfile'],
                            ['value' => 'dockercompose', 'label' => 'Compose'],
                        ]" x-bind:disabled="shouldDisable()" />
                        @if ($isStatic || $buildPack === 'static')
                            <x-forms.listbox id="staticImage" :label="__('application.web_server')" required :options="[
                                ['value' => 'nginx:alpine', 'label' => 'nginx:alpine'],
                                ['value' => 'apache:alpine', 'label' => 'apache:alpine', 'disabled' => true],
                            ]" x-bind:disabled="!canUpdate" />
                        @endif
                    </div>
                </div>
            @endif
            @if ($application->could_set_build_commands() || ($isStatic && $buildPack !== 'static'))
                <div class="mb-5 w-full border-b border-neutral-200 pb-5 dark:border-white/[0.07]">
                    <div class="grid gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="siteType" :label="__('application.site_type')" onChange="setSiteType" :options="[
                            ['value' => 'dynamic', 'label' => __('application.dynamic')],
                            ['value' => 'static', 'label' => __('common.static')],
                            ['value' => 'spa', 'label' => __('application.spa_single_page_application')],
                        ]"
                            :helper="__('application.static_the_final_build_assets_are')"
                            x-bind:disabled="!canUpdate" />
                    </div>
                </div>
            @endif
            <div class="flex flex-col gap-5">
                @if ($application->build_pack === 'dockerimage')
                    <p class="text-sm text-neutral-500 dark:text-fg-dim">{{ __('application.nothing_to_build_this_application_deploys') }}</p>
                @elseif ($application->is_archive_source)
                    <div id="site-archive-section" class="flex flex-col gap-4">
                        <div>
                            <h3 class="text-sm font-semibold text-black dark:text-fg">{{ __('application.site_archive') }}</h3>
                            <p class="mt-0.5 text-xs text-neutral-500 dark:text-fg-dim">
                                @if (preg_match('/^[0-9a-f]{40}$/', (string) $application->git_commit_sha))
                                    Current version <span class="font-mono text-black dark:text-fg">{{ substr($application->git_commit_sha, 0, 7) }}</span>.
                                @else
                                    {{ __('application.no_version_yet_upload_an_archive') }}
                                @endif
                                {{ __('application.coolify_serves_the_files_of_the') }}
                            </p>
                        </div>
                        @if (auth()->user()->can('update', $application) && auth()->user()->can('deploy', $application))
                            <x-static-archive-dropzone action="deployUpload" prepareS3Action="prepareS3ArchiveUpload" :applicationUuid="$application->uuid"
                                :message="__('application.drop_a_new_tar_tar_gz')" />
                        @endif
                        <div class="flex w-full flex-col gap-1 sm:w-96">
                            <x-forms.checkbox instantSave id="isSpa" :label="__('application.single_page_application')"
                                :helper="__('application.serve_index_html_for_paths_that')"
                                x-bind:disabled="!canUpdate" />
                            <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('application.applies_at_the_next_upload') }}</p>
                        </div>
                    </div>
                @else
                    <div class="flex flex-col gap-5">
                        @if ($buildPack === 'dockercompose')
                            <div class="flex flex-col gap-2">
                                <x-forms.repository-paths class="lg:grid-cols-2" base="baseDirectory"
                                    file="dockerComposeLocation" fileLabel="Docker compose location" compose
                                    defaultFile="/docker-compose.yaml" disabled="shouldDisable()" />
                                <div class="w-full sm:w-96">
                                    <x-forms.checkbox instantSave id="isPreserveRepositoryEnabled"
                                        :label="__('application.preserve_repository_during_deployment')"
                                        :helper="__('application.git_repository_based_on_the_base')"
                                        x-bind:disabled="shouldDisable()" />
                                </div>
                                <div class="grid gap-4 pt-4">
                                        <div class="grid gap-4 lg:grid-cols-2">
                                            <x-forms.input x-bind:disabled="shouldDisable()"
                                                :placeholder="__('application.docker_compose_build')" id="dockerComposeCustomBuildCommand"
                                                :helper="__('application.the_compose_file_path_f_flag')"
                                                :label="__('application.custom_build_command')" />
                                            <x-forms.input x-bind:disabled="shouldDisable()"
                                                :placeholder="__('application.docker_compose_up_d')" id="dockerComposeCustomStartCommand"
                                                :helper="__('application.the_compose_file_path_f_flag_and')"
                                                :label="__('application.custom_start_command')" />
                                        </div>
                                        @if ($this->dockerComposeCustomBuildCommand)
                                            <div wire:key="docker-compose-build-preview">
                                                <x-forms.input readonly value="{{ $this->dockerComposeBuildCommandPreview }}"
                                                    :label="__('application.final_build_command_preview')"
                                                    :helper="__('application.this_shows_the_actual_command_that')" />
                                            </div>
                                        @endif
                                        @if ($this->dockerComposeCustomStartCommand)
                                            <div wire:key="docker-compose-start-preview">
                                                <x-forms.input readonly value="{{ $this->dockerComposeStartCommandPreview }}"
                                                    :label="__('application.final_start_command_preview')"
                                                    :helper="__('application.this_shows_the_actual_command_that')" />
                                            </div>
                                        @endif
                                </div>
                                @if ($this->application->supportsWatchPaths())
                                    <div class="pt-4">
                                        <x-forms.textarea
                                            :helper="__('application.order_based_pattern_matching_to_filter')"
                                            placeholder="services/api/**" id="watchPaths" :label="__('application.watch_paths')"
                                            x-bind:disabled="shouldDisable()" />
                                    </div>
                                @endif
                            </div>
                        @else
                            <x-forms.repository-paths class="lg:grid-cols-2" base="baseDirectory"
                                :file="$buildPack === 'dockerfile' && !$application->dockerfile ? 'dockerfileLocation' : null"
                                fileLabel="Dockerfile location" defaultFile="/Dockerfile" disabled="!canUpdate">
                                @if ($application->could_set_build_commands())
                                    @if ($application->settings->is_static)
                                        <x-forms.input placeholder="/dist" id="publishDirectory"
                                            :label="__('common.publish_directory')" required x-bind:disabled="!canUpdate" />
                                    @else
                                        <x-forms.input placeholder="/" id="publishDirectory"
                                            :label="__('common.publish_directory')" x-bind:disabled="!canUpdate" />
                                    @endif
                                @endif
                            </x-forms.repository-paths>
                            @if ($this->application->supportsWatchPaths())
                                <div class="pb-4">
                                    <x-forms.textarea
                                        :helper="__('application.order_based_pattern_matching_to_filter')"
                                        placeholder="src/pages/**" id="watchPaths" :label="__('application.watch_paths')"
                                        x-bind:disabled="!canUpdate" />
                                </div>
                            @endif
                            @if ($application->could_set_build_commands() && ($buildPack === 'nixpacks' || $buildPack === 'railpack'))
                                <div class="grid gap-4 lg:grid-cols-3">
                                    <x-forms.input :helper="__('application.if_you_modify_this_you_probably', ['file' => $buildPack === 'railpack' ? 'railpack.json' : 'nixpacks.toml'])"
                                        id="installCommand" :label="__('application.install_command')" x-bind:disabled="!canUpdate" />
                                    <x-forms.input :helper="__('application.if_you_modify_this_you_probably', ['file' => $buildPack === 'railpack' ? 'railpack.json' : 'nixpacks.toml'])"
                                        id="buildCommand" :label="__('application.build_command')" x-bind:disabled="!canUpdate" />
                                    <x-forms.input :helper="__('application.if_you_modify_this_you_probably', ['file' => $buildPack === 'railpack' ? 'railpack.json' : 'nixpacks.toml'])"
                                        id="startCommand" :label="__('application.start_command')" x-bind:disabled="!canUpdate" />
                                </div>
                            @endif
                            @if ($buildPack !== 'dockercompose')
                                @php
                                    $hasBuildServers = \App\Models\Server::buildServers($application->team()?->id)->exists();
                                    $buildServerOptions = [
                                        ['value' => false, 'label' => __('application.deployment_server')],
                                        $hasBuildServers
                                            ? ['value' => true, 'label' => __('application.available_build_server_auto_select')]
                                            : ['value' => true, 'label' => __('application.no_build_servers_connected'), 'disabled' => true],
                                    ];
                                    $buildServerFallbackPolicy = $application->environment->project->team->is_build_server_fallback_enabled
                                        ? __('application.if_no_usable_build_server_is')
                                        : __('application.if_no_usable_build_server_is_available');
                                @endphp
                                <div class="grid gap-4 pt-2 sm:grid-cols-2">
                                    @if ($buildPack === 'dockerfile')
                                        <x-forms.input id="dockerfileTargetBuild" :label="__('application.docker_build_stage_target')"
                                            :helper="__('application.useful_if_you_have_multi_staged')"
                                            x-bind:disabled="!canUpdate" />
                                    @endif
                                    @if (in_array($buildPack, ['dockerfile', 'nixpacks', 'railpack'], true))
                                        <x-forms.input id="customDockerBuildOptions" :label="__('application.custom_docker_build_options')"
                                            :placeholder="__('application.cache_from_type_registry_ref_registry')"
                                            helper="Options that Coolify adds to the <code>docker build</code> command of the application.<br><br>Supported options: {{ implode(', ', array_keys(\App\Support\DockerBuildOptions::OPTIONS)) }}.<br><br>Placeholders: {{ \App\Support\DockerBuildOptions::placeholderList() }}. They get the values of the Coolify variables with the same name."
                                            x-bind:disabled="!canUpdate" />
                                    @endif
                                    <x-forms.listbox id="isBuildServerEnabled" :label="__('application.builder_selection')"
                                        onChange="instantSave" :options="$buildServerOptions"
                                        helper="Build your application on a dedicated build server. Only servers with the role <strong>Builds only</strong> are used. Servers with the role <strong>Deployments and builds</strong> are not used. If several build servers are connected, Coolify picks an available one automatically. {{ $buildServerFallbackPolicy }} More info in the <a href='https://coolify.io/docs/knowledge-base/server/build-server' class='underline' target='_blank'>documentation</a>."
                                        x-bind:disabled="!canUpdate" />
                                </div>
                            @endif
                        @endif
                    </div>
                @endif
            </div>
            @if ($isStatic || $buildPack === 'static')
                <div class="mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                    <div class="mb-1.5 flex items-center justify-between gap-3">
                        <label class="flex w-fit items-center gap-1.5" style="margin-bottom: 0">
                            {{ __('application.custom_nginx_configuration') }}
                            <x-helper :helper="__('application.you_can_add_custom_nginx_configuration')" />
                        </label>
                        @can('update', $application)
                            <x-modal-confirmation :title="__('application.confirm_nginx_configuration_generation')"
                                :buttonTitle="__('application.generate_default')"
                                submitAction="generateNginxConfiguration('{{ $application->settings->is_spa ? 'spa' : 'static' }}')"
                                :actions="[
                                    __('application.this_will_overwrite_your_current_custom'),
                                    __('application.the_default_configuration_will_be_generated', ['type' => $application->settings->is_spa ? 'SPA' : 'static']),
                                ]" />
                        @endcan
                    </div>
                    <x-forms.textarea id="customNginxConfiguration"
                        :placeholder="__('application.empty_means_default_configuration_will_be')" rows="10"
                        monacoEditorLanguage="nginx" useMonacoEditor x-bind:disabled="!canUpdate" />
                    @if ($application->is_archive_source)
                        <p class="mt-1.5 text-xs text-neutral-500 dark:text-fg-dim">{{ __('application.applies_at_the_next_upload') }}</p>
                    @endif
                </div>
            @endif
            @if ($buildPack === 'dockercompose')
                <div x-data="{ showRaw: true }" class="mt-5">
                    @can('update', $application)
                        <div class="mb-2 flex items-center justify-between gap-4">
                            <h3>{{ __('common.docker_compose') }}</h3>
                            <x-forms.button x-show="{{ $application->settings->is_raw_compose_deployment_enabled ? 'false' : 'true' }}"
                                @click.prevent="showRaw = !showRaw"
                                x-text="showRaw ? {{ \Illuminate\Support\Js::from(__('application.show_deployable_compose')) }} : {{ \Illuminate\Support\Js::from(__('application.show_raw_compose')) }}"></x-forms.button>
                        </div>
                        @if ($application->settings->is_raw_compose_deployment_enabled)
                            <x-forms.textarea rows="10" readonly id="dockerComposeRaw"
                                :label="__('application.docker_compose_content_applicationid_id', ['id' => $application->id])"
                                :helper="__('application.you_need_to_modify_the_docker')"
                                monacoEditorLanguage="yaml" useMonacoEditor />
                        @else
                            @if ((int) $application->compose_parsing_version >= 3)
                                <div x-show="showRaw">
                                    <x-forms.textarea rows="10" readonly id="dockerComposeRaw"
                                        :label="__('application.docker_compose_content_raw')"
                                        :helper="__('application.you_need_to_modify_the_docker')"
                                        monacoEditorLanguage="yaml" useMonacoEditor />
                                </div>
                            @endif
                            <div x-show="showRaw === false">
                                <x-forms.textarea rows="10" readonly id="dockerCompose"
                                    :label="__('application.docker_compose_content')"
                                    :helper="__('application.you_need_to_modify_the_docker')"
                                    monacoEditorLanguage="yaml" useMonacoEditor />
                            </div>
                        @endif
                    @else
                        <h3 class="mb-2">{{ __('common.docker_compose') }}</h3>
                        <x-callout type="info" :title="__('common.hidden_only_admins_can_view')" class="mb-4">
                            {{ __('application.the_docker_compose_file_can_contain') }}
                        </x-callout>
                    @endcan
                    <div class="w-full sm:w-96">
                        <x-forms.checkbox :label="__('application.escape_special_characters_in_labels')"
                            :helper="__('application.by_default_and_other_chars_is')"
                            id="isContainerLabelEscapeEnabled" instantSave
                            x-bind:disabled="!canUpdate"></x-forms.checkbox>
                        {{-- <x-forms.checkbox :label="__('application.readonly_labels')"
                            :helper="__('application.labels_are_readonly_by_default_readonly')"
                            id="isContainerLabelReadonlyEnabled" instantSave></x-forms.checkbox> --}}
                    </div>
                </div>
            @endif
            @if ($application->dockerfile)
                <div class="mt-6">
                    <x-forms.textarea :label="__('common.dockerfile')" id="dockerfile" monacoEditorLanguage="dockerfile"
                        useMonacoEditor rows="6" x-bind:disabled="!canUpdate"> </x-forms.textarea>
                </div>
            @endif
            @if ($buildPack !== 'dockercompose')
                <x-application.settings-subsection id="container-image-section" :title="$application->build_pack === 'dockerimage' ? __('common.image') : __('application.image_registry')">
                    @if ($application->destination->server->isSwarm())
                        @if ($application->build_pack !== 'dockerimage')
                            <div>{!! __('application.docker_swarm_requires_the_image_to', ['link' => '<a class="underline" href="https://coolify.io/docs/knowledge-base/docker/registry" target="_blank">'.e(__('common.here')).'</a>']) !!}</div>
                        @endif
                    @endif
                    <div class="grid gap-4 lg:grid-cols-2">
                        @if ($application->build_pack === 'dockerimage')
                            @if ($application->destination->server->isSwarm())
                                <x-forms.input required id="dockerRegistryImageName" :label="__('common.image')" placeholder="nginx"
                                    x-bind:disabled="!canUpdate" />
                                <x-forms.input id="dockerRegistryImageTag" :label="__('common.tag')" placeholder="alpine"
                                    :helper="__('application.enter_a_tag_e_g_latest')"
                                    x-bind:disabled="!canUpdate" />
                            @else
                                <x-forms.input id="dockerRegistryImageName" :label="__('common.image')" placeholder="nginx"
                                    x-bind:disabled="!canUpdate" />
                                <x-forms.input id="dockerRegistryImageTag" :label="__('common.tag')" placeholder="alpine"
                                    :helper="__('application.enter_a_tag_e_g_latest')"
                                    x-bind:disabled="!canUpdate" />
                            @endif
                        @else
                            @if (
                                $application->destination->server->isSwarm() ||
                                    $application->additional_servers->count() > 0 ||
                                    $application->settings->is_build_server_enabled ||
                                    ! $application->destination->server->canBuildApplications())
                                <x-forms.input id="dockerRegistryImageName" required :label="__('common.image')"
                                    placeholder="ghcr.io/your-org/your-app" x-bind:disabled="!canUpdate" />
                                <x-forms.input id="dockerRegistryImageTag"
                                    helper="If set, Coolify also tags the built image with this tag. The commit SHA tag stays, and the container runs it. <br><br>Example: If you set it to 'latest', Coolify pushes the image with the commit SHA tag and the latest tag. <br><br>Two applications cannot push the same Docker image name, also with different tags. Use a different image name for each application, for example ghcr.io/your-org/your-app-staging."
                                    placeholder="latest" :label="__('common.tag')"
                                    x-bind:disabled="!canUpdate" />
                            @else
                                <x-forms.input id="dockerRegistryImageName"
                                    :helper="__('application.empty_means_it_wont_push_the')"
                                    placeholder="ghcr.io/your-org/your-app"
                                    :label="__('common.image')" x-bind:disabled="!canUpdate" />
                                <x-forms.input id="dockerRegistryImageTag"
                                    placeholder="latest"
                                    helper="If set, Coolify also tags the built image with this tag. The commit SHA tag stays, and the container runs it. <br><br>Example: If you set it to 'latest', Coolify pushes the image with the commit SHA tag and the latest tag. <br><br>Two applications cannot push the same Docker image name, also with different tags. Use a different image name for each application, for example ghcr.io/your-org/your-app-staging."
                                    :label="__('common.tag')" x-bind:disabled="!canUpdate" />
                            @endif
                        @endif
                    </div>
                </x-application.settings-subsection>
            @endif
            @unless ($application->is_archive_source)
            <x-application.settings-subsection id="deployment-lifecycle-section" :title="__('application.deployment_commands')">
            <div class="grid gap-4 sm:grid-cols-2">
                <div class="flex flex-col gap-4">
                    <x-forms.input x-bind:disabled="shouldDisable()" :placeholder="__('application.php_artisan_migrate')"
                        id="preDeploymentCommand" :label="__('application.pre_deployment')"
                        :helper="__('application.an_optional_script_or_command_to')" />
                    @if ($buildPack === 'dockercompose')
                        <x-forms.input x-bind:disabled="shouldDisable()" id="preDeploymentCommandContainer"
                            :label="__('application.container_name')"
                            :helper="__('application.the_name_of_the_container_to')" />
                    @endif
                </div>
                <div class="flex flex-col gap-4">
                    <x-forms.input x-bind:disabled="shouldDisable()" :placeholder="__('application.php_artisan_migrate')"
                        id="postDeploymentCommand" :label="__('application.post_deployment')"
                        :helper="__('application.an_optional_script_or_command_to_execute')" />
                    @if ($buildPack === 'dockercompose')
                        <x-forms.input x-bind:disabled="shouldDisable()" id="postDeploymentCommandContainer"
                            :label="__('application.container_name')"
                            :helper="__('application.the_name_of_the_container_to')" />
                    @endif
                </div>
            </div>
            </x-application.settings-subsection>
            @endunless
            </x-application.settings-section>

            @if ($buildPack !== 'dockercompose')
                @php
                    $applicationDomainsUrl = route('project.application.domains', [
                        'project_uuid' => $application->environment->project->uuid,
                        'environment_uuid' => $application->environment->uuid,
                        'application_uuid' => $application->uuid,
                    ]);
                    $portsExposesDomainHint = "You can also set a different internal port for each domain on the <a class='underline dark:text-white' href='{$applicationDomainsUrl}'>Domains</a> page.";
                @endphp
                <x-modal-input :title="__('common.networking')" class="hidden" :wireIgnore="false"
                    wireOpen="networkingModalOpen" :subtitle="__('application.ports_the_container_exposes_host_port')"
                    @open-networking-modal.window="modalOpen = true">
                <x-slot:content></x-slot:content>
                <form wire:submit="submit" class="flex flex-col">
                @if ($this->detectedPortInfo)
                    @if ($this->detectedPortInfo['isEmpty'])
                        <div
                            class="flex items-start gap-2 p-4 mb-4 text-sm rounded-lg bg-warning-50 dark:bg-warning-900/20 text-warning-800 dark:text-warning-300 border border-warning-200 dark:border-warning-800">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
                                    clip-rule="evenodd" />
                            </svg>
                            <div>
                                <span class="font-semibold">{{ __('application.port_environment_variable_detected_port', ['port' => $this->detectedPortInfo['port']]) }}</span>
                                <p class="mt-1">{!! __('application.your_ports_exposes_field_is_empty', ['port' => '<strong>'.e($this->detectedPortInfo['port']).'</strong>']) !!}</p>
                            </div>
                        </div>
                    @elseif (!$this->detectedPortInfo['matches'])
                        <div
                            class="flex items-start gap-2 p-4 mb-4 text-sm rounded-lg bg-warning-50 dark:bg-warning-900/20 text-warning-800 dark:text-warning-300 border border-warning-200 dark:border-warning-800">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M8.485 2.495c.673-1.167 2.357-1.167 3.03 0l6.28 10.875c.673 1.167-.17 2.625-1.516 2.625H3.72c-1.347 0-2.189-1.458-1.515-2.625L8.485 2.495zM10 5a.75.75 0 01.75.75v3.5a.75.75 0 01-1.5 0v-3.5A.75.75 0 0110 5zm0 9a1 1 0 100-2 1 1 0 000 2z"
                                    clip-rule="evenodd" />
                            </svg>
                            <div>
                                <span class="font-semibold">{{ __('application.port_mismatch_detected') }}</span>
                                <p class="mt-1">{!! __('application.your_port_environment_variable_is_set', ['port' => '<strong>'.e($this->detectedPortInfo['port']).'</strong>']) !!}</p>
                            </div>
                        </div>
                    @else
                        <div
                            class="flex items-start gap-2 p-4 mb-4 text-sm rounded-lg bg-blue-50 dark:bg-blue-900/20 text-blue-800 dark:text-blue-300 border border-blue-200 dark:border-blue-800">
                            <svg class="w-5 h-5 shrink-0 mt-0.5" fill="currentColor" viewBox="0 0 20 20">
                                <path fill-rule="evenodd"
                                    d="M18 10a8 8 0 11-16 0 8 8 0 0116 0zm-7-4a1 1 0 11-2 0 1 1 0 012 0zM9 9a.75.75 0 000 1.5h.253a.25.25 0 01.244.304l-.459 2.066A1.75 1.75 0 0010.747 15H11a.75.75 0 000-1.5h-.253a.25.25 0 01-.244-.304l.459-2.066A1.75 1.75 0 009.253 9H9z"
                                    clip-rule="evenodd" />
                            </svg>
                            <div>
                                <span class="font-semibold">{{ __('application.port_environment_variable_configured') }}</span>
                                <p class="mt-1">{{ __('application.your_port_environment_variable_port_matches', ['port' => $this->detectedPortInfo['port']]) }}</p>
                            </div>
                        </div>
                    @endif
                @endif
                @if ((empty($portsExposes) || $portsExposes === '0') && !empty($fqdn))
                    <x-callout type="info" :title="__('application.no_ports_exposed')" class="mb-4">
                        {{ __('application.this_application_does_not_expose_any') }}
                        {{ __('application.this_behavior_is_normal_for_background') }}
                        {{ __('application.if_your_application_needs_to_handle') }}
                    </x-callout>
                @endif
                <div class="grid gap-4 lg:grid-cols-[14rem_16rem_minmax(0,1fr)]">
                    <div class="min-w-0">
                    @if ($isStatic || $buildPack === 'static')
                        <x-forms.input id="portsExposes" :label="__('application.ports_exposes')" readonly
                            :helper="$portsExposesDomainHint"
                            canGate="update" :canResource="$application"
                            x-bind:disabled="!canUpdate" />
                    @else
                        @if ($application->settings->is_container_label_readonly_enabled === false)
                            <x-forms.input placeholder="3000,3001" id="portsExposes" :label="__('application.ports_exposes')" readonly
                                :helper="__('application.readonly_labels_are_disabled_you_can').$portsExposesDomainHint"
                                canGate="update" :canResource="$application"
                                x-bind:disabled="!canUpdate" />
                        @else
                            <x-forms.input placeholder="3000,3001" id="portsExposes" :label="__('application.ports_exposes')"
                                :helper="__('application.a_comma_separated_list_of_ports_your').$portsExposesDomainHint"
                                canGate="update" :canResource="$application"
                                x-bind:disabled="!canUpdate" />
                        @endif
                    @endif
                    <p class="mt-1.5 text-xs text-neutral-500 dark:text-fg-dim">
                        {{ __('application.you_can_also_set_an_internal') }}
                        <a class="underline dark:text-white" href="{{ $applicationDomainsUrl }}" {{ wireNavigate() }}>{{ __('common.domains') }}</a>.
                    </p>
                    </div>
                    @if (!$application->destination->server->isSwarm())
                        <x-forms.input placeholder="3000:3000" id="portsMappings" :label="__('common.port_mappings')"
                            :helper="__('application.a_comma_separated_list_of_ports')"
                            x-bind:disabled="!canUpdate" />
                    @endif
                    @if (!$application->destination->server->isSwarm())
                        <x-forms.input id="customNetworkAliases" :label="__('application.network_aliases')"
                            :helper="__('application.a_comma_separated_list_of_custom')"
                            wire:model="customNetworkAliases" x-bind:disabled="!canUpdate" />
                    @endif
                </div>
                <div class="mt-5 flex justify-end gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                    <x-forms.button type="button" @click="modalOpen = false">{{ __('common.close') }}</x-forms.button>
                    <x-forms.button type="submit" isHighlighted canGate="update" :canResource="$application">{{ __('common.save') }}</x-forms.button>
                </div>
                </form>
                </x-modal-input>

                <x-application.settings-section id="container-section" :title="__('common.container')" :helper="__('application.options_and_labels_applied_to_the')">
                    @unless ($application->is_archive_source)
                    <x-forms.input
                        :helper="__('application.you_can_add_custom_docker_run')"
                        :placeholder="__('application.cap_add_sys_admin_device_dev')"
                        id="customDockerRunOptions" :label="__('common.custom_docker_options')" x-bind:disabled="!canUpdate" />
                    @endunless
                <x-application.settings-subsection id="container-labels-section" :title="__('common.labels')">
                    <div class="grid w-full gap-4 sm:grid-cols-2">
                        <x-forms.listbox id="isContainerLabelReadonlyEnabled" :label="__('application.label_management')"
                            onChange="instantSave"
                            :helper="__('application.when_coolify_manages_the_labels_they')"
                            :options="[
                                ['value' => true, 'label' => __('application.managed_by_coolify_auto_generated')],
                                ['value' => false, 'label' => __('application.managed_manually_edit_labels_yourself')],
                            ]" x-bind:disabled="!canUpdate" />
                        <x-forms.listbox id="isContainerLabelEscapeEnabled" :label="__('application.special_characters')"
                            onChange="instantSave"
                            :helper="__('application.by_default_and_other_special_characters')"
                            :options="[
                                ['value' => true, 'label' => 'Escape special characters ($ becomes $$)'],
                                ['value' => false, 'label' => __('application.keep_unescaped_allow_env_variables')],
                            ]" x-bind:disabled="!canUpdate" />
                    </div>
                    @if (count($labelHostsLostOnManagedLabels) > 0)
                        <div x-data="{ modalOpen: true }" @keydown.escape.window="modalOpen = false; $wire.cancelManagedLabels()"
                            class="relative h-auto w-auto">
                            <template x-teleport="body">
                                <div x-show="modalOpen" class="fixed inset-0 z-99 flex min-h-full items-center justify-center overflow-y-auto p-4" x-cloak>
                                    <div class="absolute inset-0 bg-black/50 backdrop-blur-[2px]"></div>
                                    <div x-trap.inert.noscroll="modalOpen" role="dialog" aria-modal="true" aria-labelledby="managed-labels-switch-title"
                                        class="application-settings-form application-settings-section relative w-full lg:min-w-[36rem] lg:max-w-2xl"
                                        style="box-shadow: 0 0 0 1px var(--coollabs-hairline), var(--shadow-modal)">
                                        <header>
                                            <h3 id="managed-labels-switch-title">{{ __('application.switch_to_labels_managed_by_coolify') }}</h3>
                                        </header>
                                        <div class="application-settings-section-body">
                                            <x-callout type="warning" :title="__('application.these_hosts_will_stop_working')" class="mb-4">
                                                {{ __('application.coolify_makes_the_labels_from_the') }}
                                                <ul class="mt-2 ml-4 list-disc">
                                                    @foreach ($labelHostsLostOnManagedLabels as $url)
                                                        <li><strong>{{ $url }}</strong></li>
                                                    @endforeach
                                                </ul>
                                                <p class="mt-2">{{ __('application.to_keep_them_add_them_on') }}</p>
                                            </x-callout>
                                            <div class="mt-4 flex flex-wrap justify-end gap-2 border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                                                <x-forms.button @click="modalOpen = false; $wire.cancelManagedLabels()">{{ __('common.cancel') }}</x-forms.button>
                                                <x-forms.button wire:click="confirmManagedLabels" @click="modalOpen = false" isError>{{ __('application.switch_anyway') }}</x-forms.button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    @endif
                    <div class="mt-5 border-t border-neutral-200 pt-5 dark:border-white/[0.07]">
                        <div class="mb-1.5 flex items-center justify-between gap-3">
                            <label class="flex w-fit items-center gap-1.5" style="margin-bottom: 0">{{ __('application.active_labels') }}</label>
                            @can('update', $application)
                                <x-modal-confirmation :title="__('application.confirm_labels_reset_to_coolify_defaults')"
                                    :buttonTitle="__('application.reset_to_defaults')" submitAction="resetDefaultLabels(true)"
                                    :actions="[
                                        __('application.all_your_custom_proxy_labels_will'),
                                        __('application.proxy_labels_traefik_caddy_etc_will'),
                                    ]" confirmationText="{{ $application->fqdn . '/' }}"
                                    confirmationLabel="Please confirm the execution of the actions by entering the Application URL below"
                                    :shortConfirmationLabel="__('application.application_url')" :confirmWithPassword="false"
                                    step2ButtonText="Permanently Reset Labels" />
                            @endcan
                        </div>
                        @if ($application->settings->is_container_label_readonly_enabled)
                            <x-forms.textarea readonly disabled rows="15" id="customLabels"
                                monacoEditorLanguage="ini" useMonacoEditor x-bind:disabled="!canUpdate"></x-forms.textarea>
                        @else
                            <x-forms.textarea rows="15" id="customLabels"
                                monacoEditorLanguage="ini" useMonacoEditor x-bind:disabled="!canUpdate"></x-forms.textarea>
                        @endif
                    </div>
                </x-application.settings-subsection>
                </x-application.settings-section>
            @endif
        </div>
    </form>

    <x-domain-conflict-modal :conflicts="$domainConflicts" :showModal="$showDomainConflictModal" confirmAction="confirmDomainUsage" />

    @script
        <script>
            $wire.$on('loadCompose', (isInit = true) => {
                // Only load compose file if user has permission (this event should only be dispatched when authorized)
                $wire.initLoadingCompose = true;
                $wire.loadComposeFile(isInit);
            });
        </script>
    @endscript
</div>
