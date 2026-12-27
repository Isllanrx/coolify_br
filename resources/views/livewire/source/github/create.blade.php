@can('create', \App\Models\GithubApp::class)
    <form wire:submit="createGitHubApp" class="flex w-full flex-col gap-4">
        <p class="text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
            {{ __('source.connect_a_github_app_for_private') }}
        </p>

        <div class="grid gap-4 sm:grid-cols-2">
            <x-forms.input id="name" :label="__('common.name')" required />
            <x-forms.input id="organization" :label="__('source.organization')" :required="$use_for_github_runners"
                :helper="$use_for_github_runners
                    ? 'GitHub Actions runners are registered at organization level. Your GitHub user must be an owner or a GitHub App manager of the organization.'
                    : 'If empty, your GitHub user will be used. For an organization, your GitHub user must be an owner or a GitHub App manager of it. GitHub Actions runners need an organization.'"
                :placeholder="$use_for_github_runners ? __('source.github_organization_for_example_coollabsio') : __('source.personal_account_when_empty')" />
        </div>

        @if (! isCloud() && auth()->user()->can('makeSystemWide', \App\Models\GithubApp::class))
            <div x-data="{ showWarning: @entangle('is_system_wide') }">
                <div class="max-w-xs">
                    <x-forms.checkbox id="is_system_wide" :label="__('source.system_wide')"
                        :helper="__('source.if_checked_this_github_app_will')" />
                </div>
                <div x-cloak x-show="showWarning" x-transition class="mt-3">
                    <x-callout type="warning" :title="__('source.shared_with_every_team')">
                        {{ __('source.system_wide_github_apps_are_available') }}
                    </x-callout>
                </div>
            </div>
        @endif

        <div>
            <p class="text-[12px] font-medium text-neutral-700 dark:text-fg-dim">{{ __('source.use_this_app_for') }}</p>
            <p class="mt-1 text-[12px] leading-5 text-neutral-500 dark:text-fg-dim">
                {{ __('source.deploying_applications_from_private_repositories_is') }}
            </p>
            <div class="mt-2 flex max-w-xs flex-col gap-1">
                <x-forms.checkbox id="use_for_pull_request_previews" :label="__('source.pull_request_previews')"
                    :helper="__('source.deploys_pull_requests_and_posts_deployment')" />
                <x-forms.checkbox id="use_for_github_runners" live :label="__('common.github_actions_runners')"
                    :helper="__('source.runs_workflow_jobs_on_your_servers')" />
            </div>
        </div>

        <div x-data="{
            open: false,
        }" class="rounded-lg border border-neutral-200 dark:border-white/[0.08]">
            <button type="button" @click="open = !open"
                class="flex w-full items-center justify-between px-3 py-2.5 text-left text-[12px] font-medium text-neutral-700 transition-colors hover:bg-neutral-50 dark:text-fg-dim dark:hover:bg-white/[0.03]">
                {{ __('source.self_hosted_enterprise_github') }}
                <svg class="size-3.5 transition-transform" :class="{ 'rotate-180': open }" viewBox="0 0 24 24"
                    fill="none" stroke="currentColor" stroke-width="2">
                    <polyline points="6 9 12 15 18 9"></polyline>
                </svg>
            </button>
            <div x-cloak x-show="open" x-collapse.duration.200ms class="border-t border-neutral-200 px-3 py-3 dark:border-white/[0.08]">
                <div class="grid gap-4 sm:grid-cols-2">
                    <x-forms.input id="html_url" :label="__('source.html_url')" required
                        :helper="__('source.for_github_enterprise_enter_your_instance')" />
                    <x-forms.input id="api_url" :label="__('source.api_url')" required
                        :helper="__('source.usually_https_api_github_com_or')" />
                    <x-forms.input id="custom_user" :label="__('source.custom_git_user')" required />
                    <x-forms.input id="custom_port" type="number" :label="__('source.custom_git_port')" required />
                </div>
            </div>
        </div>

        <x-forms.button class="mt-1 w-full justify-center" type="submit">
            {{ __('common.continue') }}
        </x-forms.button>
    </form>
@else
    <x-callout type="danger" :title="__('common.insufficient_permissions_2')">
        {{ __('source.you_dont_have_permission_to_create_new') }}
    </x-callout>
@endcan
