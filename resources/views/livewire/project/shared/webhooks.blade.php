<div>
    @if ($resource->type() === 'application')
        @php
            $manualWebhookProviders = [
                [
                    'name' => 'GitHub',
                    'url' => $githubManualWebhook,
                    'key' => 'github',
                    'secret' => 'githubManualWebhookSecret',
                    'description' => __('project.accepts_json_or_form_urlencoded_webhook'),
                ],
                [
                    'name' => 'GitLab',
                    'url' => $gitlabManualWebhook,
                    'key' => 'gitlab',
                    'secret' => 'gitlabManualWebhookSecret',
                    'description' => __('project.use_the_same_secret_when_configuring_the_webhook'),
                ],
                [
                    'name' => 'Bitbucket',
                    'url' => $bitbucketManualWebhook,
                    'key' => 'bitbucket',
                    'secret' => 'bitbucketManualWebhookSecret',
                    'description' => __('project.use_the_same_secret_when_configuring'),
                ],
                [
                    'name' => 'Gitea',
                    'url' => $giteaManualWebhook,
                    'key' => 'gitea',
                    'secret' => 'giteaManualWebhookSecret',
                    'description' => __('project.use_the_same_secret_when_configuring_the'),
                ],
            ];
        @endphp

        <div class="flex flex-col gap-6">
            <x-application.settings-section id="deploy-webhook-section" :title="__('common.deploy_webhook')"
                :helper="__('project.trigger_a_deployment_from_an_external')">
                <x-slot:actions>
                    <a class="button" href="https://coolify.io/docs/api-reference/authorization" target="_blank"
                        rel="noopener noreferrer">
                        {{ __('common.documentation_2') }}
                        <x-external-link />
                    </a>
                </x-slot:actions>
                <x-api-disabled-callout class="mb-4"
                    :message="__('project.enable_api_access_before_external_services')" />
                <x-forms.copy-input :label="__('common.deploy_webhook_url')" :text="$deploywebhook ?? ''" />
            </x-application.settings-section>

            @if ($resource->git_based() && $githubManualWebhook && $gitlabManualWebhook)
                <form wire:submit.prevent="submit" class="application-settings-form flex flex-col">
                    <x-unsaved-bar action="submit"
                        dirty="Object.entries($wire.savedSecrets).some(([property, saved]) => ($wire[property] ?? '') !== (saved ?? ''))" />
                    <x-application.settings-section id="manual-git-webhooks-section" :title="__('common.manual_git_webhooks')"
                        :helper="__('project.configure_these_endpoints_when_the_repository')" flush>
                        <x-slot:actions>
                            @if (filled($resource?->gitWebhook))
                                <a class="button" href="{{ $resource->gitWebhook }}" target="_blank"
                                    rel="noopener noreferrer">
                                    {{ __('project.repository_settings') }}
                                    <x-external-link />
                                </a>
                            @endif
                        </x-slot:actions>

                        <div class="divide-y divide-neutral-200 dark:divide-white/[0.07]">
                            @foreach ($manualWebhookProviders as $provider)
                                <section class="px-4 py-5 first:pt-4 last:pb-4"
                                    wire:key="manual-webhook-{{ str($provider['name'])->slug() }}">
                                    <div class="mb-4">
                                        <h4 class="text-sm font-semibold text-black dark:text-fg">
                                            {{ $provider['name'] }}
                                        </h4>
                                        <p class="mt-1 text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                            {{ $provider['description'] }}
                                        </p>
                                    </div>
                                    <div class="grid gap-4 md:grid-cols-2">
                                        <x-forms.copy-input :label="__('common.webhook_url')" :text="$provider['url'] ?? ''" />
                                        @can('update', $resource)
                                            <div class="flex items-end gap-2">
                                                <x-forms.input type="password" :id="$provider['secret']"
                                                    :label="__('common.webhook_secret')"
                                                    helper="Must exactly match the secret configured in {{ $provider['name'] }}. New secrets need at least 16 characters. Secrets shorter than 32 characters are locked for a minute after 30 failed deliveries, also for valid deliveries. Leave empty to disable this webhook."
                                                    autocomplete="new-password" copyable />
                                                <x-forms.button type="button"
                                                    wire:click="generateSecret('{{ $provider['key'] }}')"
                                                    :aria-label="__('project.generate_name_webhook_secret', ['name' => $provider['name']])">
                                                    {{ __('project.generate') }}
                                                </x-forms.button>
                                            </div>
                                        @else
                                            <x-forms.input disabled :label="__('common.webhook_secret')"
                                                value="Hidden (only administrators can view)" />
                                        @endcan
                                    </div>
                                </section>
                            @endforeach
                        </div>
                    </x-application.settings-section>
                </form>
            @elseif ($gitlabAppWebhook)
                <x-application.settings-section id="manual-git-webhooks-section" :title="__('common.manual_git_webhooks')"
                    :helper="__('project.gitlab_apps_cannot_register_repository_webhooks')" flush>
                    <x-slot:actions>
                        @can('view', $resource->source)
                            <a class="button" href="{{ route('source.gitlab.show', ['gitlab_app_uuid' => $resource->source->uuid]) }}"
                                {{ wireNavigate() }}>
                                {{ __('project.source_settings') }}
                            </a>
                        @endcan
                        @if (filled($resource?->gitWebhook))
                            <a class="button" href="{{ $resource->gitWebhook }}" target="_blank"
                                rel="noopener noreferrer">
                                {{ __('project.repository_settings') }}
                                <x-external-link />
                            </a>
                        @endif
                    </x-slot:actions>

                    <section class="px-4 py-5">
                        <div class="mb-4">
                            <h4 class="text-sm font-semibold text-black dark:text-fg">{{ __('project.gitlab') }}</h4>
                            <p class="mt-1 text-[13px] leading-5 text-neutral-500 dark:text-fg-dim">
                                {{ __('project.add_this_url_in_the_gitlab') }}
                            </p>
                        </div>
                        <x-forms.copy-input :label="__('common.webhook_url')" :text="$gitlabAppWebhook" />
                    </section>
                </x-application.settings-section>
            @else
                <x-application.settings-section id="manual-git-webhooks-section" :title="__('common.manual_git_webhooks')"
                    :helper="__('project.manual_repository_webhooks_are_only_required')">
                    <x-empty size="sm" :title="__('project.managed_by_your_git_app')"
                        :description="__('project.this_application_uses_an_official_git')"
                        icon-name="notifications" />
                </x-application.settings-section>
            @endif
        </div>
    @else
        <div class="application-settings-form">
            <x-application.settings-section :title="__('common.deploy_webhook')"
                :helper="__('project.trigger_an_external_deployment_with_a')">
                <x-slot:actions>
                    <a class="button" href="https://coolify.io/docs/api-reference/authorization" target="_blank"
                        rel="noopener noreferrer">
                        {{ __('common.documentation_2') }}
                        <x-external-link />
                    </a>
                </x-slot:actions>
                <x-api-disabled-callout class="mb-4"
                    :message="__('project.enable_api_access_before_external_services')" />
                <x-forms.copy-input :label="__('common.deploy_webhook_url')" :text="$deploywebhook ?? ''" />
            </x-application.settings-section>
        </div>
    @endif
</div>
