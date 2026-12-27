<div>
    @php
        $deletionBlockers = currentTeam()->deletionBlockers();
        $blockerDetails = [
            'projects' => ['label' => 'project', 'route' => 'project.index'],
            'servers' => ['label' => 'server', 'route' => 'server.index'],
            'sources' => ['label' => 'Git source', 'route' => 'source.all'],
        ];
    @endphp
    <x-slot:title>
        {{ __('team.team_danger_zone') }} | Coolify
    </x-slot>

    <x-team.settings-layout>
        <div class="application-settings-form">
            <x-application.settings-section id="team-danger-zone" :title="__('common.danger_zone_2')"
                :helper="__('team.destructive_actions_for_this_team_cannot')">
                <x-danger-zone :title="__('team.delete_team')">
                            @if (auth()->user()->roleInTeam(currentTeam()->id) !== 'owner')
                                <p>
                                    {{ __('team.only_team_owners_can_delete_this') }}
                                </p>
                            @elseif (session('currentTeam.id') === 0)
                                <p>
                                    {{ __('team.the_default_team_cannot_be_deleted') }}
                                </p>
                            @elseif(auth()->user()->teams()->count() === 1 || auth()->user()->currentTeam()->personal_team)
                                <p>
                                    {{ __('team.your_last_or_personal_team_cannot') }}
                                </p>
                            @elseif(currentTeam()->subscription)
                                <p>
                                    {!! __('team.cancel_your_link_before_deleting_this', ['link' => '<a class="font-medium text-coollabs hover:underline dark:text-brand-light" '.wireNavigate().' href="'.route('subscription.show').'">'.e(__('team.subscription')).'</a>']) !!}
                                </p>
                            @elseif($deletionBlockers === [])
                                <p>
                                    {!! __('team.permanently_delete_name_from_coolify_this', ['name' => '<strong class="font-semibold text-black dark:text-fg">'.e(currentTeam()->name).'</strong>']) !!}
                                </p>
                                <ul class="space-y-1 text-xs">
                                    <li>{{ __('team.all_members_will_lose_access_to') }}</li>
                                    <li>{{ __('team.this_team_cannot_be_restored_from') }}</li>
                                </ul>
                            @else
                                <p>
                                    {{ __('team.this_team_still_owns') }}
                                </p>
                                <ul class="space-y-1">
                                    @foreach ($deletionBlockers as $type => $count)
                                        <li>
                                            <a class="font-medium text-coollabs hover:underline dark:text-brand-light"
                                                {{ wireNavigate() }} href="{{ route($blockerDetails[$type]['route']) }}">
                                                {{ $count }} {{ str($blockerDetails[$type]['label'])->plural($count) }}
                                            </a>
                                        </li>
                                    @endforeach
                                </ul>
                                <p>
                                    {{ __('team.remove_or_move_these_resources_before') }}
                                </p>
                            @endif
                        <x-slot:action>
                            @if (
                                session('currentTeam.id') !== 0 &&
                                    auth()->user()->roleInTeam(currentTeam()->id) === 'owner' &&
                                    auth()->user()->teams()->count() > 1 &&
                                    !auth()->user()->currentTeam()->personal_team &&
                                    !currentTeam()->subscription &&
                                    $deletionBlockers === [])
                                <x-modal-confirmation :title="__('common.confirm_team_deletion')" :buttonTitle="__('team.delete_team')"
                                    isErrorButton submitAction="delete"
                                    :actions="[__('team.the_current_team_will_be_permanently')]"
                                    confirmationText="{{ currentTeam()->name }}"
                                    :confirmationLabel="__('team.enter_the_team_name_to_confirm')"
                                    :shortConfirmationLabel="__('team.team_name')" :confirmWithPassword="false"
                                    :step2ButtonText="__('common.permanently_delete')" canGate="delete"
                                    :canResource="$team" />
                            @else
                                <x-forms.button isError disabled :tooltip="__('team.resolve_the_requirements_shown_before_deleting')">
                                    {{ __('team.delete_team') }}
                                </x-forms.button>
                            @endif
                        </x-slot:action>
                </x-danger-zone>

                @if (session('currentTeam.id') !== 0 && !currentTeam()->subscription && (currentTeam()->projects->isNotEmpty() || currentTeam()->servers->isNotEmpty()))
                    <div class="mt-4 overflow-hidden rounded-lg border border-neutral-200 dark:border-white/[0.08]">
                        <div class="flex items-center justify-between gap-3 border-b border-neutral-200 px-3 py-2 dark:border-white/[0.08]">
                            <h5 class="text-sm font-medium text-black dark:text-fg">{{ __('common.resources') }}</h5>
                            <x-forms.button type="button" wire:click="refreshResources">
                                <x-reicon name="refresh" class="size-3.5" />
                                {{ __('common.refresh') }}
                            </x-forms.button>
                        </div>
                        <table class="w-full text-left text-sm">
                            <thead class="bg-neutral-50 text-[11px] uppercase tracking-wide text-neutral-500 dark:bg-coolgray-100 dark:text-fg-dim">
                                <tr>
                                    <th class="px-3 py-2 font-medium">{{ __('common.resource') }}</th>
                                    <th class="px-3 py-2 font-medium">{{ __('common.name') }}</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-neutral-200 dark:divide-white/[0.08]">
                                @foreach (currentTeam()->projects as $project)
                                    <tr class="text-[13px] text-neutral-600 hover:bg-neutral-50 dark:text-fg-dim dark:hover:bg-white/[0.03]">
                                        <td>
                                            <a class="block px-3 py-2.5" href="{{ route('project.show', ['project_uuid' => $project->uuid]) }}"
                                                target="_blank" rel="noopener noreferrer">{{ __('common.project') }}</a>
                                        </td>
                                        <td>
                                            <a class="block px-3 py-2.5 font-medium text-black dark:text-fg"
                                                href="{{ route('project.show', ['project_uuid' => $project->uuid]) }}"
                                                target="_blank" rel="noopener noreferrer">{{ $project->name }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                                @foreach (currentTeam()->servers as $server)
                                    <tr class="text-[13px] text-neutral-600 hover:bg-neutral-50 dark:text-fg-dim dark:hover:bg-white/[0.03]">
                                        <td>
                                            <a class="block px-3 py-2.5" href="{{ route('server.show', ['server_uuid' => $server->uuid]) }}"
                                                target="_blank" rel="noopener noreferrer">{{ __('common.server') }}</a>
                                        </td>
                                        <td>
                                            <a class="block px-3 py-2.5 font-medium text-black dark:text-fg"
                                                href="{{ route('server.show', ['server_uuid' => $server->uuid]) }}"
                                                target="_blank" rel="noopener noreferrer">{{ $server->name }}</a>
                                        </td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                @endif
            </x-application.settings-section>
        </div>
    </x-team.settings-layout>
</div>
