<div>
    <x-slot:title>
        {{ __('common.notifications') }} | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="flex flex-col gap-6">
        <form wire:submit="submit" class="application-settings-form">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.email_delivery')">
                <x-slot:actions>
                    @php
                        $canSendTest = auth()->user()->isAdminFromSession() && auth()->user()->can('sendTest', $settings);
                        $sendTestReason = match (true) {
                            ! $canSendTest => 'Only admins can send a test email.',
                            ! $team->isNotificationEnabled('email') => 'Save an email provider first.',
                            default => null,
                        };
                    @endphp
                    @if ($sendTestReason === null)
                        <x-modal-input :title="__('common.send_test_email')">
                            <x-slot:content>
                                <button type="button" class="button">
                                    <x-reicon name="notifications" class="size-3.5" />
                                    {{ __('common.send_test') }}
                                </button>
                            </x-slot:content>
                            <form wire:submit.prevent="sendTestEmail" class="flex w-full flex-col gap-4">
                                <x-forms.input wire:model="testEmailAddress" :placeholder="__('common.test_example_com')"
                                    id="testEmailAddress" :label="__('common.recipient')" required />
                                <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.08]">
                                    <button type="submit" @click="modalOpen=false"
                                        class="button button-highlighted">
                                        {{ __('common.send_email') }}
                                    </button>
                                </div>
                            </form>
                        </x-modal-input>
                    @else
                        <button type="button" class="button" disabled title="{{ $sendTestReason }}">
                            <x-reicon name="notifications" class="size-3.5" />
                            {{ __('common.send_test') }}
                        </button>
                    @endif
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="lg:col-span-2">
                        @if (isCloud())
                            <div class="w-full sm:w-72">
                                <x-forms.listbox canGate="update" :canResource="$settings" id="useInstanceEmailSettings" :label="__('notification_settings.email_service')"
                                    onChange="instantSave"
                                    :disabled="!auth()->user()->can('update', $settings)" :options="[
                                        ['value' => true, 'label' => __('notification_settings.use_hosted_email_service')],
                                        ['value' => false, 'label' => __('notification_settings.use_team_email_settings')],
                                    ]" />
                            </div>
                        @else
                            <div class="w-full sm:w-72">
                                <x-forms.listbox canGate="update" :canResource="$settings" id="useInstanceEmailSettings" :label="__('notification_settings.email_service')"
                                    onChange="instantSave"
                                    :disabled="!auth()->user()->can('update', $settings)" :options="[
                                        ['value' => true, 'label' => __('notification_settings.use_system_wide_settings')],
                                        ['value' => false, 'label' => __('notification_settings.use_team_email_settings')],
                                    ]" />
                            </div>
                        @endif
                    </div>
                </div>
            </x-application.settings-section>
        </form>

        @if (!$useInstanceEmailSettings)
            <div class="application-settings-form">
                <x-application.settings-section :title="__('notification_settings.email_provider')"
                    :description="__('common.only_one_provider_sends_email_select')">
                    <x-slot:badges>
                        <div class="w-40">
                            <x-forms.listbox canGate="update" :canResource="$settings" id="emailProvider"
                                onChange="selectEmailProvider"
                                :disabled="!auth()->user()->can('update', $settings)"
                                :options="collect(email_provider_labels())
                                    ->map(fn ($label, $value) => ['value' => $value, 'label' => $label])
                                    ->values()
                                    ->all()" />
                        </div>
                    </x-slot:badges>
                    <div class="grid gap-4 lg:grid-cols-3">
                        @if ($emailProvider === 'none')
                            <p class="text-sm text-neutral-500 lg:col-span-3 dark:text-neutral-400">
                                {{ __('notification_settings.the_team_does_not_get_email') }}
                            </p>
                        @endif

                        @if ($emailProvider !== $this->activeEmailProvider)
                            <div class="lg:col-span-3">
                                <x-callout type="warning" :title="__('common.not_active_yet')">
                                    {{ __('common.enter_the_email_provider_settings_and', ['email_provider' => email_provider_labels()[$emailProvider]]) }}
                                    @if ($this->activeEmailProvider === 'none')
                                        {{ __('notification_settings.until_then_the_team_does_not') }}
                                    @else
                                        {{ __('common.until_then_coolify_sends_email_with', ['active_email_provider' => email_provider_labels()[$this->activeEmailProvider]]) }}
                                    @endif
                                </x-callout>
                            </div>
                        @endif

                        @if ($emailProvider === 'smtp')
                            @include('livewire.partials.smtp-server-picker')
                        @elseif ($emailProvider === 'resend')
                            <div>
                                @can('update', $settings)
                                    <x-forms.input canGate="update" :canResource="$settings" required type="password"
                                        id="resendApiKey" :placeholder="__('common.api_key')" :label="__('common.resend_api_key')"
                                        autocomplete="new-password" />
                                @else
                                    <x-forms.input disabled :label="__('common.resend_api_key')" value="Hidden (only admins can view)" />
                                @endcan
                            </div>
                            <x-forms.input canGate="update" :canResource="$settings" required id="resendFromName"
                                :helper="__('common.name_shown_in_email_from_resend')" :label="__('common.from_name')" />
                            <x-forms.input canGate="update" :canResource="$settings" required id="resendFromAddress"
                                :helper="__('common.address_used_in_email_from_resend')"
                                :label="__('common.from_address')" />
                        @endif
                    </div>
                </x-application.settings-section>
            </div>
        @endif

        <div class="application-settings-form">
            <x-application.settings-section :title="__('common.notification_events')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <x-notification.event-multiselect :settings="$settings" id="deployment-email-events" :label="__('common.deployments')"
                        :events="[
                            ['property' => 'deploymentSuccessEmailNotifications', 'label' => __('common.deployment_success'), 'enabled' => $deploymentSuccessEmailNotifications],
                            ['property' => 'deploymentFailureEmailNotifications', 'label' => __('common.deployment_failure'), 'enabled' => $deploymentFailureEmailNotifications],
                        ]" />
                    <x-notification.event-multiselect :settings="$settings" id="resource-email-events" :label="__('common.resources')"
                        :events="[
                            ['property' => 'statusChangeEmailNotifications', 'label' => __('common.resource_status_changes'), 'enabled' => $statusChangeEmailNotifications],
                            ['property' => 'restartLimitReachedEmailNotifications', 'label' => __('common.restart_limit_reached'), 'enabled' => $restartLimitReachedEmailNotifications],
                            ['property' => 'imageVulnerabilitiesEmailNotifications', 'label' => 'Image vulnerabilities', 'enabled' => $imageVulnerabilitiesEmailNotifications],
                        ]" />
                    <x-notification.event-multiselect :settings="$settings" id="backup-email-events" :label="__('common.backups')"
                        :events="[
                            ['property' => 'backupSuccessEmailNotifications', 'label' => __('common.backup_success'), 'enabled' => $backupSuccessEmailNotifications],
                            ['property' => 'backupFailureEmailNotifications', 'label' => __('common.backup_failure'), 'enabled' => $backupFailureEmailNotifications],
                        ]" />
                    <x-notification.event-multiselect :settings="$settings" id="scheduled-task-email-events"
                        :label="__('common.scheduled_tasks_2')" :events="[
                            ['property' => 'scheduledTaskSuccessEmailNotifications', 'label' => __('common.scheduled_task_success'), 'enabled' => $scheduledTaskSuccessEmailNotifications],
                            ['property' => 'scheduledTaskFailureEmailNotifications', 'label' => __('common.scheduled_task_failure'), 'enabled' => $scheduledTaskFailureEmailNotifications],
                        ]" />
                    <x-notification.event-multiselect :settings="$settings" id="server-email-events" :label="__('common.server')"
                        :events="[
                            ['property' => 'dockerCleanupSuccessEmailNotifications', 'label' => __('common.docker_cleanup_success'), 'enabled' => $dockerCleanupSuccessEmailNotifications],
                            ['property' => 'dockerCleanupFailureEmailNotifications', 'label' => __('common.docker_cleanup_failure'), 'enabled' => $dockerCleanupFailureEmailNotifications],
                            ['property' => 'serverDiskUsageEmailNotifications', 'label' => __('notification_settings.server_disk_usage'), 'enabled' => $serverDiskUsageEmailNotifications],
                            ['property' => 'serverReachableEmailNotifications', 'label' => __('common.server_reachable'), 'enabled' => $serverReachableEmailNotifications],
                            ['property' => 'serverUnreachableEmailNotifications', 'label' => __('common.server_unreachable'), 'enabled' => $serverUnreachableEmailNotifications],
                            ['property' => 'serverPatchEmailNotifications', 'label' => __('common.server_patching'), 'enabled' => $serverPatchEmailNotifications],
                            ['property' => 'serverAutoUpdateEmailNotifications', 'label' => 'Automatic security updates', 'enabled' => $serverAutoUpdateEmailNotifications],
                            ['property' => 'traefikOutdatedEmailNotifications', 'label' => __('common.traefik_proxy_outdated'), 'enabled' => $traefikOutdatedEmailNotifications],
                        ]" />
                </div>
                <div class="mt-4">
                    <x-forms.checkbox canGate="update" :canResource="$settings" instantSave="instantSaveDeploymentCommitDetails"
                        id="deploymentCommitDetailsEmailNotifications"
                        :label="__('notification_settings.include_commit_details_in_deployment_emails')"
                        :helper="__('notification_settings.adds_the_commit_sha_branch_and')" />
                </div>
            </x-application.settings-section>
        </div>
    </div>
    </x-notification.settings-layout>
</div>
