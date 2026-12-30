<div x-data x-init="$nextTick(() => { if ($refs.autofocusInput) $refs.autofocusInput.focus(); })"
    class="mt-8 w-full max-w-[920px] lg:mt-3">
    <form wire:submit="submit">
        <section class="application-settings-section">
            <div class="application-settings-section-header">
                <div>
                    <h2>{{ __('new_resource.docker_image') }}</h2>
                    <p>{{ __('new_resource.deploy_an_existing_image_from_docker') }}</p>
                </div>
                <x-forms.button type="submit" isHighlighted>{{ __('new_resource.create_application') }}</x-forms.button>
            </div>
            <div class="application-settings-section-body space-y-4">
                <x-forms.input id="imageName" :label="__('new_resource.image_name')"
                    :placeholder="__('new_resource.nginx_ghcr_io_user_app_v1')"
                    :helper="__('new_resource.paste_a_complete_image_reference_or')"
                    required autofocus />
                <div class="grid gap-3 sm:grid-cols-[minmax(0,1fr)_auto_minmax(0,1fr)] sm:items-end"
                    aria-label="{{ __('new_resource.tag_and_sha256_digest_are_mutually') }}">
                    <x-forms.input id="imageTag" :label="__('common.tag')" placeholder="latest"
                        :helper="__('new_resource.use_a_mutable_tag_such_as')" />
                    <div
                        class="flex items-center justify-center text-xs font-semibold text-neutral-400 sm:h-9 dark:text-fg-faint">
                        <span>{{ __('new_resource.or') }}</span>
                    </div>
                    <x-forms.input id="imageSha256" :label="__('new_resource.sha256_digest')"
                        :placeholder="__('new_resource.59e02939b1bf39f16c93138a28727aec')"
                        :helper="__('new_resource.use_the_64_character_digest_without')" />
                </div>
            </div>
        </section>
    </form>
</div>
