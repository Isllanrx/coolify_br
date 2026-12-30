@can('create', App\Models\S3Storage::class)
    <div class="w-full">
        <div class="mb-4">{!! __('storage.for_more_details_please_visit_the', ['link' => '<a class="underline dark:text-brand-light" href="https://coolify.io/docs/knowledge-base/s3/introduction" target="_blank">'.e(__('storage.coolify_docs')).'</a>']) !!}</div>
        <form class="flex flex-col gap-2" wire:submit='submit'>
            <div class="w-64">
                <x-forms.listbox required live id="type" :label="__('common.type')" :options="App\Enums\BackupStorageType::options()" />
            </div>
            <div class="flex gap-2">
                <x-forms.input required :label="__('common.name')" id="name" />
                <x-forms.input :label="__('common.description')" id="description" />
            </div>
            @if ($type === 's3')
                {{-- Sends the endpoint right away, so the URL style below follows the provider. --}}
                <div x-on:change="$wire.$commit()">
                    <x-forms.domain-input id="endpointParts" errorId="endpoint" host-label="Host"
                        host-placeholder="minio.internal or 192.168.1.50" />
                </div>
                <div class="flex gap-2">
                    <x-forms.input required :label="__('storage.bucket')" id="bucket" />
                    <x-forms.input required :helper="__('storage.region_only_required_for_aws_leave')"
                        :label="__('common.region')" id="region" />
                </div>
                <div class="flex gap-2">
                    <x-forms.input required type="password" :label="__('storage.access_key')" id="key" />
                    <x-forms.input required type="password" :label="__('storage.secret_key')" id="secret" />
                </div>
                <div class="w-64">
                    <x-forms.checkbox id="usePathStyleEndpoint" :label="__('storage.use_path_style_urls')"
                        :helper="__('storage.turn_this_off_for_providers_that')" />
                    <x-forms.checkbox id="skipTlsVerification" :label="__('storage.skip_tls_certificate_verification')"
                        :helper="__('storage.turn_this_on_only_for_an')" />
                </div>
            @else
                @if ($type === 'webdav')
                    <x-forms.domain-input id="endpointParts" errorId="endpoint" host-label="Host"
                        host-placeholder="cloud.example.com" port-placeholder="443"
                    path-placeholder="/remote.php/dav/files/USER/backups"
                    path-helper="The path of the backup directory on the WebDAV server, for example /remote.php/dav/files/USER/backups for Nextcloud." />
                @else
                    @include('livewire.storage.server-endpoint-fields', ['defaultPort' => $type === 'sftp' ? 22 : 21])
                @endif
                @if ($type === 'sftp')
                    <x-forms.input required :label="__('common.username')" id="key" autocomplete="off" />
                    @include('livewire.storage.sftp-login-fields')
                @else
                    <div class="flex gap-2">
                        <x-forms.input required :label="__('common.username')" id="key" autocomplete="off" />
                        <x-forms.input required type="password" :label="__('common.password')" id="secret" />
                    </div>
                @endif
                <p class="text-xs text-neutral-500 dark:text-fg-dim">{{ __('storage.backups_keep_their_full_path_on') }}
                </p>
            @endif

            <x-forms.button class="mt-4" type="submit" wire:target="submit">
                {{ __('storage.validate_connection_continue') }}
            </x-forms.button>
        </form>
    </div>
@else
    <x-callout type="danger" :title="__('common.insufficient_permissions')">
        {{ __('storage.you_dont_have_permission_to_create') }}
    </x-callout>
@endcan
