<div class="mt-8 w-full max-w-none lg:mt-3">
    <section class="application-settings-section">
        <div class="application-settings-section-header">
            <div>
                <h2>{{ __('new_resource.static_site_upload') }}</h2>
                <p>{{ __('new_resource.upload_the_built_files_of_a') }}</p>
            </div>
        </div>
        <div class="application-settings-section-body flex flex-col gap-3">
            <x-static-archive-dropzone action="createFromUpload" prepareS3Action="prepareS3Upload" />
            <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('new_resource.the_archive_can_have_the_files') }}</p>
            <div wire:loading wire:target="createFromUpload">
                <x-loading text="Creating the application..." />
            </div>
        </div>
    </section>
</div>
