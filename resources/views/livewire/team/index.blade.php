<div>
    <x-slot:title>
        {{ __('common.teams') }} | Coolify
    </x-slot>

    <x-team.settings-layout>
    <div class="flex flex-col gap-6">
        <form wire:submit="submit" class="application-settings-form">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section :title="__('common.general')"
                :description="__('team.manage_this_teams_identity_and_shared')">
                <div class="grid gap-4 lg:grid-cols-2">
                    <div class="lg:col-span-2" x-data="{
                        processing: false,
                        uploadError: null,
                        async prepareAvatar(event) {
                            const file = event.target.files?.[0];
                            if (!file) return;
                            this.processing = true;
                            this.uploadError = null;

                            try {
                                const image = await new Promise((resolve, reject) => {
                                    const element = new Image();
                                    element.onload = () => resolve(element);
                                    element.onerror = reject;
                                    element.src = URL.createObjectURL(file);
                                });
                                const cropSize = Math.min(image.naturalWidth, image.naturalHeight);
                                const canvas = document.createElement('canvas');
                                canvas.width = 256;
                                canvas.height = 256;
                                const context = canvas.getContext('2d');
                                context.fillStyle = '#ffffff';
                                context.fillRect(0, 0, 256, 256);
                                context.drawImage(image, (image.naturalWidth - cropSize) / 2, (image.naturalHeight - cropSize) / 2, cropSize, cropSize, 0, 0, 256, 256);
                                const blob = await new Promise((resolve, reject) => canvas.toBlob(value => value ? resolve(value) : reject(new Error('JPEG compression failed')), 'image/jpeg', 0.8));
                                const compressed = new File([blob], 'team-avatar.jpg', { type: 'image/jpeg' });
                                this.$wire.upload('avatar', compressed, async () => {
                                    await this.$wire.uploadAvatar();
                                    this.processing = false;
                                }, () => {
                                    this.processing = false;
                                    this.uploadError = @js(__('common.the_image_could_not_be_uploaded'));
                                });
                            } catch (error) {
                                this.processing = false;
                                this.uploadError = @js(__('common.the_image_could_not_be_processed'));
                            }
                            event.target.value = '';
                        },
                    }">
                        <div class="mb-2 text-sm font-medium leading-4">{{ __('common.avatar') }}</div>
                        <div class="flex items-center gap-4">
                            <x-team.avatar :team="$team" class="size-16 rounded-xl! text-2xl" />
                            @can('update', $team)
                                <div class="flex min-w-0 flex-1 flex-col gap-2">
                                    <div class="flex flex-wrap gap-2">
                                        <input x-ref="avatarInput" type="file" x-on:change="prepareAvatar($event)" accept="image/jpeg,image/png,image/webp" class="hidden">
                                        <x-forms.button type="button" x-on:click="$refs.avatarInput.click()" x-bind:disabled="processing">
                                            <span x-text="processing ? @js(__('common.uploading')) : @js(__('common.browse'))"></span>
                                        </x-forms.button>
                                        @if ($team->avatar_path)
                                            <x-forms.button type="button" wire:click="removeAvatar" x-bind:disabled="processing" isError>{{ __('common.remove') }}</x-forms.button>
                                        @endif
                                    </div>
                                    <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('team.jpg_png_or_webp_shown_in') }}</p>
                                    <p x-cloak x-show="uploadError" x-text="uploadError" class="text-xs text-red-500"></p>
                                    @error('avatar') <p class="text-xs text-red-500">{{ $message }}</p> @enderror
                                </div>
                            @endcan
                        </div>
                    </div>
                    <x-forms.input id="name" :label="__('common.name')" required canGate="update" :canResource="$team" />
                    <x-forms.input id="description" :label="__('common.description')" canGate="update" :canResource="$team" />
                    <div class="lg:col-span-2">
                        <x-forms.listbox canGate="update" :canResource="$team" id="is_mcp_server_enabled" :label="__('common.mcp_server')"
                            :helper="__('team.controls_whether_this_teams_api_tokens')"
                            :disabled="! auth()->user()->can('update', $team)" :options="[
                                ['value' => false, 'label' => __('team.disabled_for_this_team')],
                                ['value' => true, 'label' => __('team.enabled_for_this_team')],
                            ]" />
                    </div>
                    <div class="lg:col-span-2">
                        <x-forms.listbox canGate="update" :canResource="$team" id="is_terminal_api_enabled" :label="__('common.terminal_api')"
                            helper="Controls whether this team's terminal API tokens can run commands on servers and application containers. The Terminal API setting in Settings > Advanced must also be enabled on the instance."
                            :disabled="! auth()->user()->can('update', $team)" :options="[
                                ['value' => false, 'label' => 'Disabled for this team'],
                                ['value' => true, 'label' => 'Enabled for this team'],
                            ]" />
                    </div>
                    <div class="lg:col-span-2">
                        <x-forms.listbox canGate="update" :canResource="$team"
                            id="is_build_server_fallback_enabled" :label="__('team.build_server_fallback')"
                            :helper="__('team.controls_what_happens_when_an_application')"
                            :disabled="! auth()->user()->can('update', $team)" :options="[
                                ['value' => true, 'label' => __('team.build_on_the_deployment_server')],
                                ['value' => false, 'label' => __('team.fail_the_deployment')],
                            ]" />
                    </div>
                    <div class="lg:col-span-2">
                        <x-forms.listbox canGate="update" :canResource="$team" id="is_two_factor_required"
                            :label="__('common.two_factor_authentication')"
                            :helper="__('team.when_required_members_without_two_factor')"
                            :disabled="! auth()->user()->can('update', $team)" :options="[
                                ['value' => false, 'label' => __('team.optional_for_members')],
                                ['value' => true, 'label' => __('team.required_for_all_members')],
                            ]" />
                    </div>
                </div>
            </x-application.settings-section>
        </form>

    </div>
    </x-team.settings-layout>
</div>
