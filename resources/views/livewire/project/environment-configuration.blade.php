<div>
    @if ($polls)
        <div wire:poll.3s wire:key="config-sync-poll" class="hidden"></div>
    @endif
    <x-slot:title>{{ data_get_str($environment, 'name')->limit(10) }} > Config as code | Coolify</x-slot>
    <div class="w-full max-w-none">
        <header class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-start sm:justify-between">
            <div class="min-w-0">
                <div class="flex items-center gap-3">
                    <h1 class="truncate text-[24px]! leading-7! font-semibold! tracking-tight!">{{ __('project.config_as_code') }}</h1>
                    <x-experimental-icon :label="__('common.beta')" class="shrink-0 [&>svg]:size-4" />
                </div>
                @if ($link)
                    <div class="mt-1 flex min-w-0 flex-wrap items-center gap-x-3 gap-y-1 text-[13px] text-neutral-500 dark:text-fg-dim">
                        <x-project-config.sync-badge :status="$status" />
                        @if ($link->isGit())
                            <span class="min-w-0 truncate">
                                <span class="text-neutral-700 dark:text-fg">{{ $link->repository }}</span>
                                · {{ $link->branch }} · {{ $link->file_path }}
                            </span>
                        @else
                            <span>{{ __('project.applied_through_the_api') }}</span>
                        @endif
                    </div>
                @else
                    <p class="mt-1 text-[13px] text-neutral-500 dark:text-fg-dim">
                        {{ __('project.manage_name_with_a_coolify_json', ['name' => $environment->name]) }}
                    </p>
                @endif
            </div>
            <div class="flex w-fit shrink-0 items-center gap-2">
                @if ($isTeamAdmin)
                    <x-forms.button wire:click="downloadExport" :title="__('project.download_coolify_json_with_the_current')">
                        <x-reicon name="download" class="size-3.5" />
                        {{ __('common.export') }}
                    </x-forms.button>
                @endif
                @if ($link && $isTeamAdmin)
                    @if ($link->isSuspended())
                        <x-modal-input :title="__('project.resume_the_sync')" wireOpen="resumeModalOpen" :wireIgnore="false" :contentClicks="false" isLarge>
                            <x-slot:content>
                                <x-forms.button wire:click="previewResume" wire:target="previewResume">{{ __('project.resume_sync') }}</x-forms.button>
                            </x-slot:content>
                            <div class="flex flex-col gap-4">
                                <x-project-config.plan-groups :changes="$resumePlan['changes'] ?? []" :values="$isTeamAdmin" />
                                <div class="flex justify-end gap-2">
                                    <x-forms.button @click="modalOpen = false">{{ __('common.cancel') }}</x-forms.button>
                                    <x-forms.button isHighlighted wire:click="confirmResume" wire:target="confirmResume">{{ __('project.resume_and_apply') }}</x-forms.button>
                                </div>
                            </div>
                        </x-modal-input>
                    @else
                        <x-forms.button wire:click="suspend" :title="__('project.edits_in_coolify_work_again_while')">
                            {{ __('project.pause_sync') }}
                        </x-forms.button>
                    @endif
                @endif
                @if (! $link && $isTeamAdmin)
                    <x-modal-input :title="__('project.connect_repository')" :buttonTitle="__('project.connect_repository')" isHighlightedButton
                        :wireIgnore="false" isLarge>
                        @include('livewire.project.partials.config-connect-form')
                    </x-modal-input>
                @endif
            </div>
        </header>

        <div class="flex flex-col gap-6">
            @if (! $link)
                <x-application.settings-section :title="__('project.how_it_works')"
                    :helper="__('project.the_file_describes_every_resource_of')">
                    <ol class="grid gap-4 text-[13px] sm:grid-cols-3">
                        @foreach ([
                            ['download', 'Download the file', 'Coolify writes the current settings of this environment. Secret values stay out of it.'],
                            ['upload', 'Commit it', 'Put coolify.json in the repository and branch that this environment follows.'],
                            ['link', 'Connect the repository', 'Coolify plans the file. Safe changes apply on each push; removals wait for you.'],
                        ] as $index => [$icon, $title, $text])
                            <li class="flex gap-3">
                                <span class="flex size-7 shrink-0 items-center justify-center rounded-md border border-neutral-200 bg-neutral-50 text-neutral-500 dark:border-white/[0.08] dark:bg-white/[0.04] dark:text-fg-dim">
                                    <x-reicon :name="$icon" class="size-3.5" />
                                </span>
                                <div class="min-w-0">
                                    <p class="font-medium text-black dark:text-fg">{{ $index + 1 }}. {{ $title }}</p>
                                    <p class="mt-0.5 text-[12px] leading-4 text-neutral-500 dark:text-fg-dim">{{ $text }}</p>
                                </div>
                            </li>
                        @endforeach
                    </ol>
                    @unless ($isTeamAdmin)
                        <p class="mt-4 text-[12px] text-neutral-500 dark:text-fg-faint">{{ __('project.only_a_team_admin_can_connect') }}</p>
                    @endunless
                </x-application.settings-section>
            @else
                @if ($link->isSuspended())
                    <x-callout type="warning" :title="__('project.sync_paused')">
                        {{ __('project.pushes_are_planned_but_not_applied') }}
                    </x-callout>
                @endif

                @if ($status['state'] === 'failed' && $latest)
                    <x-callout type="danger" :title="__('project.the_last_sync_failed')">
                        {{ $latest->error }}
                        @if ($latest->file_contents !== null)
                            <button type="button" wire:click="retry('{{ $latest->uuid }}')"
                                class="ml-1 font-semibold underline-offset-2 hover:underline">{{ __('project.try_again') }}</button>
                        @endif
                    </x-callout>
                @endif

                @if ($waiting)
                    @php($changeCount = count($waiting->plan['changes'] ?? []))
                    <x-application.settings-section :title="__('project.changes_waiting_for_approval')" flush
                        helper="{{ $waiting->commit_sha ? 'Commit '.substr($waiting->commit_sha, 0, 7).'. ' : '' }}Removed resources stop and leave Coolify. Their data stays unless you select it.">
                        <x-project-config.plan-groups :changes="$waiting->plan['changes'] ?? []" deleteDataModel="deleteData" :canDelete="$canApprove" :values="$isTeamAdmin" />
                        <div class="flex items-center justify-between gap-3 border-t border-neutral-200 px-4 py-3 dark:border-white/[0.06]">
                            <p class="text-[12px] text-neutral-500 dark:text-fg-dim">
                                {{ $changeCount }} {{ $changeCount === 1 ? 'change' : 'changes' }}. Deploys from this push wait for the approval.
                            </p>
                            @if ($canApprove)
                                <x-modal-confirmation wire:key="approve-{{ $waiting->uuid }}" :title="__('project.approve_and_apply_2')"
                                    :buttonTitle="__('project.approve_and_apply')" isErrorButton submitAction="approve('{{ $waiting->uuid }}')"
                                    :actions="['Apply every change of this plan to the environment.']" :confirmWithText="false" />
                            @else
                                <x-forms.button disabled tooltip="Approving needs delete access to this environment.">{{ __('project.approve_and_apply') }}</x-forms.button>
                            @endif
                        </div>
                    </x-application.settings-section>
                @endif

                @if ($latest && ! empty($latest->plan['missing_required']))
                    <x-callout type="warning" :title="__('project.values_needed')">
                        {{ __('project.set_these_variables_in_coolify_then') }}
                        @foreach ($latest->plan['missing_required'] as $key => $names)
                            <span class="block"><code>{{ $key }}</code>: {{ implode(', ', $names) }}</span>
                        @endforeach
                    </x-callout>
                @endif

                <x-application.settings-section :title="__('common.source')" :helper="__('project.where_coolify_reads_the_file')">
                    <dl class="grid gap-x-6 gap-y-3 text-[13px] sm:grid-cols-2 lg:grid-cols-3">
                        @if ($link->isGit())
                            <div class="min-w-0"><dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('common.repository') }}</dt><dd class="truncate" title="{{ $link->repository }}">{{ $link->repository }}</dd></div>
                            <div><dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('common.branch') }}</dt><dd>{{ $link->branch }}</dd></div>
                            <div><dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('common.file') }}</dt><dd>{{ $link->file_path }}</dd></div>
                        @else
                            <div><dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('project.mode') }}</dt><dd>{{ __('project.applied_through_the_api') }}</dd></div>
                        @endif
                        <div>
                            <dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('common.server') }}</dt>
                            <dd>{{ $link->readServer?->name ?? 'No server' }} @if ($link->destination && $link->readServer && $link->readServer->destinations()->count() > 1) <span class="text-neutral-500 dark:text-fg-dim">({{ $link->destination->network }})</span>@endif</dd>
                        </div>
                        <div>
                            <dt class="text-[11px] text-neutral-500 dark:text-fg-faint">{{ __('project.last_applied') }}</dt>
                            <dd>
                                @if ($link->lastAppliedRevision)
                                    <code>{{ substr((string) $link->lastAppliedRevision->commit_sha, 0, 7) ?: 'from the API' }}</code>
                                    <span class="text-neutral-500 dark:text-fg-dim">{{ $link->lastAppliedRevision->applied_at?->diffForHumans() }}</span>
                                @else
                                    {{ __('common.never') }}
                                @endif
                            </dd>
                        </div>
                    </dl>
                    @if ($isTeamAdmin)
                        <div class="mt-4">
                            <x-modal-input :title="__('project.change_server')" :buttonTitle="__('project.change_server')" :wireIgnore="false" isLarge>
                                <div class="flex flex-col gap-4">
                                    <p class="text-[13px] text-neutral-500 dark:text-fg-dim">
                                        {{ __('project.resources_that_name_no_server_in') }}
                                    </p>
                                    <x-forms.listbox id="serverDestinationUuid" :label="__('common.server')" helper="{{ $link->isGit() ? 'Coolify also reads the file on this server.' : '' }}"
                                        :options="collect($connectServers)->map(fn ($server) => ['value' => $server['uuid'], 'label' => $server['name']])->all()" />
                                    @if ($serverError)
                                        <p class="text-[13px] text-red-600 dark:text-red-400">{{ $serverError }}</p>
                                    @endif
                                    @if ($serverPlan)
                                        <div class="overflow-hidden rounded-lg border border-neutral-200 dark:border-white/[0.08]">
                                            @foreach ($serverPlan['errors'] ?? [] as $error)
                                                <p class="px-3 pt-2 text-[12px] text-red-600 dark:text-red-400"><code>{{ $error['path'] }}</code>: {{ $error['message'] }}</p>
                                            @endforeach
                                            @foreach ($serverPlan['warnings'] ?? [] as $warning)
                                                <p class="px-3 pt-2 text-[12px] text-amber-700 dark:text-amber-300">{{ $warning }}</p>
                                            @endforeach
                                            @if (empty($serverPlan['changes']))
                                                <p class="px-3 py-2 text-[12px] text-neutral-500 dark:text-fg-dim">{{ __('project.no_resource_moves') }}</p>
                                            @else
                                                <x-project-config.plan-groups :changes="$serverPlan['changes']" compact values />
                                            @endif
                                        </div>
                                    @endif
                                    <div class="flex justify-end gap-2">
                                        <x-forms.button wire:click="previewServerChange" wire:target="previewServerChange">{{ __('common.show_plan') }}</x-forms.button>
                                        @if ($serverPlan && empty($serverPlan['errors']))
                                            <x-forms.button isHighlighted wire:click="changeServer" wire:target="changeServer">{{ __('project.change_server') }}</x-forms.button>
                                        @endif
                                    </div>
                                </div>
                            </x-modal-input>
                        </div>
                    @endif
                    <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-white/[0.06]">
                        <x-forms.checkbox id="autoApply" instantSave="saveAutoApply" :disabled="! $isTeamAdmin"
                            :label="__('project.apply_safe_changes_automatically')"
                            :helper="__('project.when_this_is_off_every_push')" />
                    </div>
                    @if ($webhook)
                        <div class="mt-4 border-t border-neutral-200 pt-4 dark:border-white/[0.06]" x-data="{ open: false }">
                            <button type="button" @click="open = !open" class="flex items-center gap-1.5 text-[13px] font-medium text-black dark:text-fg" :aria-expanded="open">
                                <x-reicon name="chevron-down" class="size-3.5 transition-transform duration-150 ease-out" ::class="open ? '' : '-rotate-90'" />
                                {{ __('project.set_up_a_webhook') }}
                            </button>
                            <p class="mt-1 text-[12px] text-neutral-500 dark:text-fg-dim">
                                {{ __('project.needed_when_the_repository_does_not') }}
                            </p>
                            <div x-show="open" x-cloak class="mt-3 grid gap-3 sm:grid-cols-2">
                                <x-forms.input type="password" :label="__('project.secret')" :value="$webhook['webhook_secret']" readonly copyable />
                                @foreach ($webhook['webhook_urls'] as $provider => $url)
                                    <x-forms.copy-input :label="(['github' => 'GitHub', 'gitlab' => 'GitLab'][$provider] ?? ucfirst($provider)).' URL'" :text="$url" />
                                @endforeach
                            </div>
                        </div>
                    @endif
                </x-application.settings-section>

                @if ($latest && ! empty($latest->plan['warnings']))
                    <x-application.settings-section :title="__('project.not_in_the_file')" collapsible
                        :helper="__('project.these_resources_are_in_the_environment')">
                        <ul class="space-y-1 text-[13px] text-neutral-600 dark:text-fg-dim">
                            @foreach ($latest->plan['warnings'] as $warning)
                                <li>{{ str_replace(' is not managed by coolify.json.', '', $warning) }}</li>
                            @endforeach
                        </ul>
                    </x-application.settings-section>
                @endif

                <x-application.settings-section :title="__('common.history')" flush :helper="__('project.one_row_for_each_push_or')">
                    @if ($revisions->isEmpty())
                        <x-empty :title="__('project.no_syncs_yet')" description="Push to {{ $link->branch ?? 'the branch' }} to plan the file." />
                    @else
                        <table class="w-full text-left text-[13px]">
                            <thead class="text-[11px] text-neutral-500 dark:text-fg-faint">
                                <tr>
                                    <th class="px-4 py-2 font-medium">{{ __('common.status') }}</th>
                                    <th class="px-2 py-2 font-medium">{{ __('common.commit') }}</th>
                                    <th class="px-2 py-2 font-medium">{{ __('project.changes') }}</th>
                                    <th class="hidden px-2 py-2 font-medium sm:table-cell">{{ __('project.from') }}</th>
                                    <th class="px-2 py-2 font-medium">{{ __('project.when') }}</th>
                                    <th class="px-4 py-2"></th>
                                </tr>
                            </thead>
                            @foreach ($revisions as $revision)
                                @php($revisionChanges = $revision->plan['changes'] ?? [])
                                <tbody wire:key="revision-{{ $revision->uuid }}" x-data="{ open: false }"
                                    class="border-t border-neutral-200 dark:border-white/[0.06]">
                                    <tr @if ($revisionChanges !== [] || $revision->error) @click="open = !open" class="cursor-pointer hover:bg-neutral-50 dark:hover:bg-white/[0.02]" @endif>
                                        <td class="px-4 py-2">
                                            <x-status-badge size="sm" :label="ucfirst(str_replace('_', ' ', $revision->status->value))"
                                                :type="match ($revision->status) {
                                                    \App\Enums\ConfigRevisionStatus::Applied => 'success',
                                                    \App\Enums\ConfigRevisionStatus::Failed => 'error',
                                                    \App\Enums\ConfigRevisionStatus::WaitingApproval => 'warning',
                                                    default => 'neutral',
                                                }"
                                                :pulse="in_array($revision->status, [\App\Enums\ConfigRevisionStatus::Applying, \App\Enums\ConfigRevisionStatus::Planned], true)" />
                                        </td>
                                        <td class="px-2 py-2"><code class="text-[12px]">{{ $revision->commit_sha ? substr($revision->commit_sha, 0, 7) : '-' }}</code></td>
                                        <td class="px-2 py-2 text-neutral-600 dark:text-fg-dim">{{ count($revisionChanges) ?: '-' }}</td>
                                        <td class="hidden px-2 py-2 text-neutral-600 sm:table-cell dark:text-fg-dim">{{ ['api' => 'API', 'push' => 'Push', 'link' => 'Link', 'retry' => 'Retry'][$revision->trigger] ?? $revision->trigger }}</td>
                                        <td class="px-2 py-2 text-neutral-600 dark:text-fg-dim" title="{{ $revision->created_at }}">{{ $revision->created_at?->diffForHumans() }}</td>
                                        <td class="px-4 py-2 text-right" @click.stop>
                                            @if ($revision->status === \App\Enums\ConfigRevisionStatus::Applying && $isTeamAdmin)
                                                <button type="button" wire:click="release('{{ $revision->uuid }}')" class="text-[12px] font-medium text-neutral-600 hover:text-black dark:text-fg-dim dark:hover:text-fg">{{ __('project.release') }}</button>
                                            @elseif ($revision->status === \App\Enums\ConfigRevisionStatus::Failed && $revision->file_contents !== null)
                                                @can('update', $environment)
                                                    <button type="button" wire:click="retry('{{ $revision->uuid }}')" class="text-[12px] font-medium text-neutral-600 hover:text-black dark:text-fg-dim dark:hover:text-fg">{{ __('project.retry') }}</button>
                                                @endcan
                                            @endif
                                        </td>
                                    </tr>
                                    <tr x-show="open" x-cloak>
                                        <td colspan="6" class="bg-neutral-50/60 pb-2 dark:bg-white/[0.015]">
                                            @if ($revision->error)
                                                <p class="px-4 pt-2 text-[12px] text-red-600 dark:text-red-400">{{ $revision->error }}</p>
                                            @endif
                                            @if ($revisionChanges !== [])
                                                <x-project-config.plan-groups :changes="$revisionChanges" compact :values="$isTeamAdmin" />
                                            @endif
                                        </td>
                                    </tr>
                                </tbody>
                            @endforeach
                        </table>
                    @endif
                </x-application.settings-section>

                @if ($isTeamAdmin)
                    <x-danger-zone :title="__('project.disconnect_coolify_json')">
                        <p>{{ __('project.the_resources_stay_and_can_be') }}</p>
                        <x-slot:action>
                            <x-modal-confirmation :title="__('project.disconnect_coolify_json_2')" :buttonTitle="__('project.disconnect')" isErrorButton
                                submitAction="disconnect" :actions="['Stop managing this environment with coolify.json.']"
                                :confirmWithText="false" />
                        </x-slot:action>
                    </x-danger-zone>
                @endif
            @endif
        </div>
    </div>
</div>
