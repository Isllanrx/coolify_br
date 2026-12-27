<div>
    <x-slot:title>
        {{ $github_app->name ?: __('common.github_app') }} | {{ __('common.sources') }} | Coolify
    </x-slot>

    @if (session('error'))
        <span x-data x-init="$wire.dispatch('error', @js(session('error')))" />
    @endif
    @if (session('success'))
        <span x-data x-init="$wire.dispatch('success', @js(session('success')))" />
    @endif

    @if (data_get($github_app, 'app_id'))
        @php
            $githubAppRouteParameters = ['github_app_uuid' => $github_app->uuid];
            $showSettingsSidebar = in_array($activeTab, ['general', 'permissions', 'resources', 'danger'], true);
            $settingsMenuItems = [
                [
                    'label' => __('common.general'),
                    'route' => 'source.github.show',
                    'active' => $activeTab === 'general',
                    'icon' => 'settings',
                ],
                [
                    'label' => __('common.permissions'),
                    'route' => 'source.github.permissions',
                    'active' => $activeTab === 'permissions',
                    'icon' => 'keys',
                ],
                [
                    'label' => __('common.resources'),
                    'route' => 'source.github.resources',
                    'active' => $activeTab === 'resources',
                    'icon' => 'grid',
                ],
                [
                    'label' => __('common.danger_zone'),
                    'route' => 'source.github.danger',
                    'active' => $activeTab === 'danger',
                    'icon' => 'danger',
                ],
            ];
        @endphp

        <x-dashboard.navbar section="source" :parameters="$githubAppRouteParameters"
            :title="$name ?: __('common.github_app')"
            :subtitle="filled($organization) ? __('source.github_app_for_organization', ['organization' => $organization]) : __('source.private_github_source')"
            :mobileTitleOnly="true" />

        @if ($showSettingsSidebar)
            <section class="application-settings-workspace mt-4 w-full max-w-none lg:mt-0">
                <div class="grid min-w-0 gap-8 xl:grid-cols-[210px_minmax(0,1fr)] xl:gap-8">
                    <x-main-nav-menu back-label="Sources" back-title="Back to Integrations" :name="$github_app->name ?: 'GitHub App'"
                        data-settings-search-items="{{ json_encode(settingsSearchItems(['GitHub App' => $settingsMenuItems], $githubAppRouteParameters)) }}">
                        <nav aria-label="{{ __('source.github_app_settings') }}"
                            class="grid grid-cols-1 gap-0.5">
                            @foreach ($settingsMenuItems as $menuItem)
                                @if ($menuItem['label'] === __('common.danger_zone'))
                                    <div class="col-span-full my-2 border-t border-neutral-200 dark:border-white/[0.06]" aria-hidden="true"></div>
                                @endif
                                <a wire:key="github-app-settings-{{ str($menuItem['label'])->slug() }}"
                                    @class([
                                        'menu-item',
                                        'menu-item-active' => $menuItem['active'],
                                    ])
                                    {{ wireNavigate() }}
                                    href="{{ route($menuItem['route'], $githubAppRouteParameters) }}">
                                    <x-reicon :name="$menuItem['icon']" class="menu-item-icon" />
                                    <span class="menu-item-label">{{ $menuItem['label'] }}</span>
                                </a>
                            @endforeach
                        </nav>
                    </x-main-nav-menu>

                    <div class="min-w-0">
                        @if (!data_get($github_app, 'installation_id') && $activeTab === 'general')
                            <div class="application-settings-form">
                                <x-application.settings-section :title="__('source.complete_github_installation')"
                                    :description="__('source.choose_which_repositories_this_github_app')">
                                    <div class="flex flex-col items-start gap-4 sm:flex-row sm:items-center sm:justify-between">
                                        <div class="flex items-start gap-3">
                                            <div
                                                class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-warning/10 text-warning">
                                                <x-reicon name="alert-triangle" class="size-4" />
                                            </div>
                                            <p class="max-w-xl text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
                                                {{ __('source.repository_access_has_not_been_installed') }}
                                            </p>
                                        </div>
                                        @can('update', $github_app)
                                        <a class="button shrink-0 button-highlighted"
                                            href="{{ getInstallationPath($github_app) }}">
                                            {{ __('source.install_repositories') }}
                                            <x-external-link />
                                        </a>
                                        @endcan
                                    </div>
                                </x-application.settings-section>
                            </div>
                        @elseif ($activeTab === 'general')
                            @php
                                $privateKeyOptions = collect([
                                    blank($github_app->private_key_id)
                                        ? ['value' => 0, 'label' => __('common.select_a_private_key')]
                                        : null,
                                    ...$privateKeys->map(fn ($privateKey) => [
                                        'value' => $privateKey->id,
                                        'label' => $privateKey->name,
                                    ])->all(),
                                ])->filter()->values()->all();
                            @endphp

                            <form wire:submit="submit" class="application-settings-form">
                                <x-unsaved-bar action="submit" />
                                <x-application.settings-section :title="__('common.general')"
                                    :description="__('source.connection_and_authentication_settings_for_this')">
                                    <x-slot:actions>
                                        @if ($isConnected)
                                            <x-forms.button type="button" canGate="update" :canResource="$github_app"
                                                wire:click.prevent="testConnection">
                                                {{ __('source.test_connection') }}
                                            </x-forms.button>
                                        @endif
                                        <x-forms.button type="button" canGate="update" :canResource="$github_app"
                                            wire:click.prevent="updateGithubAppName">
                                            <x-reicon name="refresh" class="size-3.5" />
                                            {{ __('source.sync_name') }}
                                        </x-forms.button>
                                        @can('update', $github_app)
                                            <a href="{{ $this->getGithubAppNameUpdatePath() }}" class="button">
                                                {{ __('common.rename') }}
                                                <x-external-link />
                                            </a>
                                            <a href="{{ getInstallationPath($github_app) }}" class="button">
                                                {{ __('source.repositories') }}
                                                <x-external-link />
                                            </a>
                                        @endcan
                                    </x-slot:actions>

                                    <div class="grid gap-4 lg:grid-cols-2">
                                        <x-forms.input canGate="update" :canResource="$github_app" id="name" :label="__('source.app_name')" />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="organization"
                                            :label="__('source.organization')" :placeholder="__('source.personal_account_when_empty')" />

                                        @if (!isCloud())
                                            @can('makeSystemWide', \App\Models\GithubApp::class)
                                            <div class="lg:col-span-2">
                                                <x-forms.listbox canGate="update" :canResource="$github_app" id="isSystemWide" :label="__('common.availability')" :options="[
                                                    ['value' => false, 'label' => __('source.only_this_team')],
                                                    ['value' => true, 'label' => __('source.every_team_on_this_instance')],
                                                ]"
                                                    :helper="__('source.system_wide_github_apps_can_be')"
                                                    :disabled="!auth()->user()->can('update', $github_app)" />
                                            </div>
                                            @endcan
                                            @if ($isSystemWide)
                                                <div class="lg:col-span-2">
                                                    <x-callout type="warning" :title="__('source.shared_with_every_team')">
                                                        {{ __('source.use_team_specific_github_apps_when') }}
                                                    </x-callout>
                                                </div>
                                            @endif
                                        @endif

                                        <x-forms.input canGate="update" :canResource="$github_app" id="htmlUrl"
                                            :label="__('source.html_url')" />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="apiUrl"
                                            :label="__('source.api_url')" />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="customUser"
                                            :label="__('common.user')" required />
                                        <x-forms.input canGate="update" :canResource="$github_app" type="number"
                                            id="customPort" :label="__('common.port')" required />
                                        <x-forms.input canGate="update" :canResource="$github_app" type="number" id="appId"
                                            :label="__('source.app_id')" required />
                                        <x-forms.input canGate="update" :canResource="$github_app" type="number"
                                            id="installationId" :label="__('source.installation_id')" required
                                            helper="{{ filled($github_app->installation_account) ? 'Installed on '.$github_app->installation_account.'. ' : '' }}To use this GitHub App with another account or organization, click Repositories and install it there. Coolify adds a new source for each installation." />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="clientId"
                                            :label="__('common.client_id')" type="password" required />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="clientSecret"
                                            :label="__('common.client_secret')" type="password" required />
                                        <x-forms.input canGate="update" :canResource="$github_app" id="webhookSecret"
                                            :label="__('common.webhook_secret')" type="password" required />
                                        <x-forms.listbox canGate="update" :canResource="$github_app" id="privateKeyId" :label="__('common.private_key_2')" required
                                            :options="$privateKeyOptions" :disabled="!auth()->user()->can('update', $github_app)" />
                                    </div>
                                </x-application.settings-section>
                            </form>
                        @elseif ($activeTab === 'danger')
                            <div class="application-settings-form">
                                <x-application.settings-section id="github-app-danger-section" :title="__('common.danger_zone_2')"
                                    :helper="__('source.destructive_actions_for_this_github_app')">
                                    <x-danger-zone :title="__('source.delete_github_app')">
                                                <p>
                                                    {!! __('source.permanently_delete_name_from_coolify_applications', ['name' => '<strong class="font-semibold text-black dark:text-fg">'.e($name ?: __('source.this_github_app')).'</strong>']) !!}
                                                </p>
                                                <ul class="space-y-1 text-xs">
                                                    <li>{{ __('source.the_app_registration_on_github_is') }}</li>
                                                    <li>{{ __('source.linked_applications_keep_their_git_settings') }}</li>
                                                    <li>{{ __('source.this_source_cannot_be_restored_from') }}</li>
                                                </ul>
                                            <x-slot:action>
                                                @can('delete', $github_app)
                                                    <x-modal-confirmation :title="__('source.confirm_github_app_deletion')" isErrorButton
                                                        :buttonTitle="__('common.delete')" submitAction="delete"
                                                        :actions="[__('source.the_selected_github_app_will_be')]"
                                                        confirmationText="{{ data_get($github_app, 'name') }}"
                                                        :confirmationLabel="__('source.please_confirm_the_execution_of_the')"
                                                        :shortConfirmationLabel="__('source.github_app_name')" :confirmWithPassword="false"
                                                        :step2ButtonText="__('common.permanently_delete')" />
                                                @else
                                                    <x-forms.button isError disabled canGate="delete" :canResource="$github_app"
                                                        :tooltip="__('source.you_do_not_have_permission_to_delete')">
                                                        {{ __('common.delete') }}
                                                    </x-forms.button>
                                                @endcan
                                            </x-slot:action>
                                    </x-danger-zone>

                                    @cannot('delete', $github_app)
                                        <div class="mt-4">
                                            <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                                                {{ __('source.contact_a_team_administrator_if_this') }}
                                            </x-callout>
                                        </div>
                                    @endcannot
                                </x-application.settings-section>
                            </div>
                        @elseif ($activeTab === 'permissions')
                            @include('livewire.source.github.permissions')
                        @elseif ($activeTab === 'resources')
                            @include('livewire.source.github.resources')
                        @endif
                    </div>
                </div>
            </section>
        @endif
    @else
        <header class="mb-8 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <h1 class="truncate text-[24px]! leading-7! font-semibold! tracking-tight!">
                    {{ $name ?: __('common.github_app') }}
                </h1>
                <p class="mt-1 text-[13px] text-neutral-500 dark:text-fg-dim">
                    {{ __('source.finish_registering_this_github_app_before') }}
                </p>
            </div>
            @can('delete', $github_app)
                <div class="shrink-0">
                    <x-modal-confirmation :title="__('source.confirm_github_app_deletion')" isErrorButton
                        :buttonTitle="__('common.delete')" submitAction="delete"
                        :actions="[__('source.the_selected_github_app_will_be')]"
                        confirmationText="{{ data_get($github_app, 'name') }}"
                        :confirmationLabel="__('source.please_confirm_the_execution_of_the')"
                        :shortConfirmationLabel="__('source.github_app_name')" :confirmWithPassword="false"
                        :step2ButtonText="__('common.permanently_delete')" />
                </div>
            @endcan
        </header>

        @can('create', $github_app)
            @php
                $endpointOptions = collect([
                    $fqdn ? ['value' => $fqdn, 'label' => __('source.use_value', ['value' => $fqdn])] : null,
                    $ipv4 ? ['value' => $ipv4, 'label' => __('source.use_value', ['value' => $ipv4])] : null,
                    $ipv6 ? ['value' => $ipv6, 'label' => __('source.use_value', ['value' => $ipv6])] : null,
                    config('app.url')
                        ? ['value' => config('app.url'), 'label' => __('source.use_value', ['value' => config('app.url')])]
                        : null,
                ])->filter()->values()->all();
            @endphp

            <div class="grid gap-4 lg:grid-cols-2">
                <div class="application-settings-form flex"
                    x-data="{
                        webhookEndpoint: $wire.entangle('webhook_endpoint').live,
                        useCustomWebhookEndpoint: $wire.entangle('use_custom_webhook_endpoint').live,
                        customWebhookEndpoint: $wire.entangle('custom_webhook_endpoint').live,
                    }">
                    <x-application.settings-section :title="__('source.automated_installation')" class="[&>.application-settings-section-body]:flex [&>.application-settings-section-body]:flex-1 [&>.application-settings-section-body]:flex-col"
                        :description="__('source.register_through_githubs_manifest_flow_with')">
                        <x-slot:actions>
                            <x-status-badge :label="__('source.recommended')" type="success" />
                        </x-slot:actions>

                        <div class="flex min-h-[24rem] flex-1 flex-col gap-4">
                            @if (!isCloud() || isDev())
                                <x-forms.listbox id="use_custom_webhook_endpoint" :label="__('source.webhook_endpoint')"
                                    :live="true" :options="[
                                        ['value' => false, 'label' => __('source.use_an_instance_endpoint')],
                                        ['value' => true, 'label' => __('source.use_a_custom_endpoint')],
                                    ]"
                                    x-model="useCustomWebhookEndpoint"
                                    :helper="__('source.use_a_custom_public_url_when')" />
                                <div x-show="!useCustomWebhookEndpoint">
                                    <x-forms.listbox id="webhook_endpoint" :label="__('source.instance_endpoint')"
                                        :options="$endpointOptions" x-model="webhookEndpoint" />
                                    @if (!$this->hasPublicWebhookEndpoint())
                                        <x-callout type="warning" :title="__('source.no_public_endpoint')" class="mt-2">
                                            This instance has no domain and no public IP, so GitHub cannot send
                                            webhooks to it. Set the <code>URL</code> or the
                                            <code>Instance public IPv4</code> in
                                            <a href="{{ route('settings.index') }}" class="font-medium underline">{{ __('common.settings') }}</a>,
                                            or use a custom endpoint.
                                        </x-callout>
                                    @endif
                                </div>
                                <div x-cloak x-show="useCustomWebhookEndpoint">
                                    <x-forms.input canGate="create" :canResource="$github_app"
                                        x-model="customWebhookEndpoint" id="custom_webhook_endpoint" type="url"
                                        :label="__('source.custom_endpoint')" placeholder="https://coolify.example.com"
                                        :helper="__('source.do_not_include_webhooks')" />
                                </div>
                            @else
                                <p class="text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
                                    {{ __('source.register_the_github_app_before_using') }}
                                </p>
                            @endif

                            <div
                                class="rounded-lg border border-neutral-200 bg-neutral-50 p-3 text-[12px] leading-5 text-neutral-600 dark:border-white/[0.08] dark:bg-white/[0.05] dark:text-fg-dim">
                                <p class="font-medium text-black dark:text-fg">{{ __('source.mandatory_permissions') }}</p>
                                <p class="mt-1">{{ __('source.contents_read_metadata_read_email_read') }}</p>
                            </div>

                            <x-forms.listbox id="preview_deployment_permissions"
                                :label="__('source.preview_deployment_access')" :options="[
                                    ['value' => false, 'label' => __('source.do_not_update_pull_requests')],
                                    ['value' => true, 'label' => __('source.read_and_update_pull_requests')],
                                ]"
                                :helper="__('source.write_access_lets_coolify_post_deployment')" />

                            <x-forms.listbox id="deployment_status_permissions"
                                :label="__('source.github_deployments')" :options="[
                                    ['value' => false, 'label' => 'Do not create GitHub deployments'],
                                    ['value' => true, 'label' => 'Create GitHub deployments'],
                                ]"
                                :helper="__('source.deployments_write_access_lets_coolify_show')" />

                            <x-forms.listbox id="github_runners" :label="__('common.github_actions_runners')"
                                :disabled="blank($github_app->organization)"
                                :options="[
                                    ['value' => false, 'label' => __('source.do_not_run_workflow_jobs')],
                                    ['value' => true, 'label' => __('source.run_workflow_jobs_on_your_servers')],
                                ]"
                                :helper="filled($github_app->organization)
                                    ? __('source.adds_the_organization_self_hosted_runners')
                                    : __('source.only_github_apps_that_belong_to')" />

                            <button type="button"
                                class="button mt-auto w-full justify-center button-highlighted"
                                x-on:click.prevent="createGithubApp(webhookEndpoint, useCustomWebhookEndpoint, customWebhookEndpoint, $wire.preview_deployment_permissions, $wire.deployment_status_permissions, {{ Illuminate\Support\Js::from($administration) }}, $wire.github_runners)">
                                {{ __('source.register_with_github') }}
                            </button>
                        </div>
                    </x-application.settings-section>
                </div>

                <div class="application-settings-form flex">
                    <x-application.settings-section :title="__('source.manual_installation')" class="[&>.application-settings-section-body]:flex [&>.application-settings-section-body]:flex-1 [&>.application-settings-section-body]:flex-col"
                        :description="__('source.enter_github_app_credentials_manually_for')">
                        <x-slot:actions>
                            <x-status-badge :label="__('common.advanced')" type="neutral" />
                        </x-slot:actions>

                        <div class="flex min-h-[24rem] flex-1 flex-col">
                            <div
                                class="flex size-10 items-center justify-center rounded-xl border border-neutral-200 bg-neutral-50 text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.035] dark:text-fg-dim">
                                <x-reicon name="settings" class="size-5" />
                            </div>
                            <p class="mt-4 max-w-md text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
                                {{ __('source.use_this_path_when_the_automated') }}
                            </p>
                            <button type="button" class="button mt-auto w-fit"
                                wire:click.prevent="createGithubAppManually">
                                {{ __('source.continue_manually') }}
                                <x-reicon name="arrow-right" class="size-3.5" />
                            </button>
                        </div>
                    </x-application.settings-section>
                </div>
            </div>
        @else
            <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
                {{ __('source.you_do_not_have_permission_to') }}
            </x-callout>
        @endcan

        @can('update', $github_app)
        <script>
            function createGithubApp(webhook_endpoint, use_custom_webhook_endpoint, custom_webhook_endpoint,
                preview_deployment_permissions, deployment_status_permissions, administration, github_runners) {
                const {
                    organization,
                    html_url
                } = @js($github_app->only(['organization', 'html_url']));
                const selectedEndpoint = webhook_endpoint ? webhook_endpoint.trim() : '';
                const customEndpoint = custom_webhook_endpoint ? custom_webhook_endpoint.trim() : '';
                if (use_custom_webhook_endpoint && !customEndpoint) {
                    window.toast(@js(__('common.error')), { type: 'danger', description: @js(__('source.please_enter_a_custom_webhook_endpoint')) });
                    return;
                }
                if (!use_custom_webhook_endpoint && !selectedEndpoint) {
                    window.toast(@js(__('common.error')), { type: 'danger', description: @js(__('source.please_enter_a_webhook_endpoint')) });
                    return;
                }
                let baseUrl = (use_custom_webhook_endpoint ? customEndpoint : selectedEndpoint).replace(/\/+$/, '');
                const name = @js($name);
                const manifestState = @js($manifestState);
                const isDev = @js(config('app.env')) === 'local';
                const devWebhook = @js(config('constants.webhooks.dev_webhook'));
                if (isDev && devWebhook) {
                    baseUrl = devWebhook;
                }
                const webhookBaseUrl = `${baseUrl}/webhooks`;
                const organizationPath = organization ? encodeURIComponent(organization.replace(/^\/+|\/+$/g, '')) : '';
                const path = organizationPath ? `organizations/${organizationPath}/settings/apps/new` : 'settings/apps/new';
                const default_permissions = {
                    contents: 'read',
                    metadata: 'read',
                    emails: 'read',
                    administration: 'read'
                };
                const default_events = ['push'];
                if (preview_deployment_permissions) {
                    default_permissions.pull_requests = 'write';
                    default_events.push('pull_request');
                }
                if (deployment_status_permissions) {
                    default_permissions.deployments = 'write';
                }
                if (administration) {
                    default_permissions.administration = 'write';
                }
                if (github_runners && organization) {
                    default_permissions.organization_self_hosted_runners = 'write';
                    default_permissions.actions = 'write';
                    default_events.push('workflow_job');
                }

                const data = {
                    name,
                    url: baseUrl,
                    hook_attributes: {
                        url: `${webhookBaseUrl}/source/github/events`,
                        active: true,
                    },
                    redirect_url: `${webhookBaseUrl}/source/github/redirect`,
                    callback_urls: [`${baseUrl}/login/github/app`],
                    public: false,
                    request_oauth_on_install: false,
                    setup_url: `${webhookBaseUrl}/source/github/install`,
                    setup_on_update: true,
                    default_permissions,
                    default_events
                };
                const form = document.createElement('form');
                form.setAttribute('method', 'post');
                form.setAttribute('action', `${html_url}/${path}?state=${manifestState}`);
                const input = document.createElement('input');
                input.setAttribute('id', 'manifest');
                input.setAttribute('name', 'manifest');
                input.setAttribute('type', 'hidden');
                input.setAttribute('value', JSON.stringify(data));
                form.appendChild(input);
                document.getElementsByTagName('body')[0].appendChild(form);
                form.submit();
            }
        </script>
        @endcan
    @endif
</div>
