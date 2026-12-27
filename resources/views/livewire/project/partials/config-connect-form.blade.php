<div class="flex flex-col gap-4">
    <div class="grid gap-4 sm:grid-cols-2">
        <x-forms.listbox id="connectSourceType" :label="__('common.source')" live :options="[
            ['value' => 'public', 'label' => 'Public repository'],
            ['value' => 'github_app', 'label' => 'GitHub App', 'disabled' => empty($connectSources['github_app'] ?? [])],
            ['value' => 'gitlab_app', 'label' => 'GitLab App', 'disabled' => empty($connectSources['gitlab_app'] ?? [])],
            ['value' => 'gitea_app', 'label' => 'Gitea App', 'disabled' => empty($connectSources['gitea_app'] ?? [])],
            ['value' => 'deploy_key', 'label' => 'Deploy key', 'disabled' => empty($connectSources['deploy_key'] ?? [])],
        ]" />
        @if ($connectSourceType !== 'public')
            <x-forms.listbox id="connectSourceUuid" label="{{ ['github_app' => 'GitHub App', 'gitlab_app' => 'GitLab App', 'gitea_app' => 'Gitea App', 'deploy_key' => 'Deploy key'][$connectSourceType] ?? 'Source' }}"
                :options="collect($connectSources[$connectSourceType] ?? [])->map(fn ($item) => ['value' => $item['uuid'], 'label' => $item['name']])->all()" />
        @endif
    </div>
    <x-forms.input id="connectRepository" :label="__('common.repository')" placeholder="https://github.com/acme/infra or acme/infra" required />
    <div class="grid gap-4 sm:grid-cols-3">
        <x-forms.input id="connectBranch" :label="__('common.branch')" required />
        <x-forms.input id="connectFilePath" :label="__('common.file')" :helper="__('project.path_in_the_repository')" />
        <x-forms.listbox id="connectDestinationUuid" :label="__('common.server')" :helper="__('project.coolify_reads_the_file_on_this')"
            :options="collect($connectServers)->map(fn ($server) => ['value' => $server['uuid'], 'label' => $server['name']])->all()" />
    </div>

    @if ($connectError)
        <p class="text-[13px] text-red-600 dark:text-red-400">{{ $connectError }}</p>
    @endif

    @if ($connectPlan)
        <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-white/[0.08]">
            <p class="border-b border-neutral-200 px-3 py-2 text-[12px] font-medium dark:border-white/[0.08]">
                Plan of commit <code>{{ substr((string) ($connectPlan['commit'] ?? ''), 0, 7) }}</code>
            </p>
            @foreach ($connectPlan['errors'] ?? [] as $error)
                <p class="px-3 pt-2 text-[12px] text-red-600 dark:text-red-400"><code>{{ $error['path'] }}</code>: {{ $error['message'] }}</p>
            @endforeach
            <x-project-config.plan-groups :changes="$connectPlan['changes'] ?? []" compact values />
        </div>
        <x-callout type="warning" :title="__('project.who_can_change_this_environment')">
            {{ __('project.anyone_who_can_push_to_connect', ['connect_branch' => $connectBranch, 'connect_repository' => $connectRepository]) }}
        </x-callout>
    @endif

    <div class="flex justify-end gap-2">
        <x-forms.button wire:click="previewConnect" wire:target="previewConnect">{{ __('common.show_plan') }}</x-forms.button>
        @if ($connectPlan && empty($connectPlan['errors']))
            <x-forms.button isHighlighted wire:click="connect" wire:target="connect">{{ __('project.connect') }}</x-forms.button>
        @endif
    </div>
</div>
