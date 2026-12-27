<form wire:submit="submit" class="application-settings-form">
    <x-unsaved-bar action="submit" />

    <x-application.settings-section :title="__('common.general')"
        description="{{ $storage->isS3() ? 'S3-compatible destination' : $storage->type->label().' destination' }} used by database and volume backups.">
        <x-slot:actions>
            @can('validateConnection', $storage)
                <x-forms.button type="button" wire:click="testConnection">
                    <x-reicon name="check-circle" class="size-3.5" />
                    {{ __('common.validate_connection') }}
                </x-forms.button>
            @endcan
        </x-slot:actions>

        <div class="grid gap-4 lg:grid-cols-2">
            <x-forms.input canGate="update" :canResource="$storage" :label="__('common.name')" id="name" />
            <x-forms.input canGate="update" :canResource="$storage" :label="__('common.description')" id="description" />
            <x-forms.input :label="__('common.type')" :value="$storage->type->label()" disabled
                :helper="__('storage.the_type_cannot_change_after_creation')" />
            <div></div>
            @if ($storage->isS3())
            <div class="lg:col-span-2">
                @can('update', $storage)
                    {{-- Sends the endpoint right away, so the URL style below follows the provider. --}}
                    <div x-on:change="$wire.$commit()">
                        <x-forms.domain-input id="endpointParts" errorId="endpoint" host-label="Host"
                            host-placeholder="minio.internal or 192.168.1.50" />
                    </div>
                @else
                    <x-forms.input :label="__('common.endpoint')" :value="$endpoint" disabled />
                @endcan
            </div>
            <x-forms.input canGate="update" :canResource="$storage" required :label="__('storage.bucket')" id="bucket" />
            <x-forms.input canGate="update" :canResource="$storage" required :label="__('common.region')" id="region" />
            @if ($isPasswordHiddenForMember)
                <x-forms.input :label="__('storage.access_key_2')" disabled value="Hidden (only admins can view)" />
                <x-forms.input :label="__('storage.secret_key_2')" disabled value="Hidden (only admins can view)" />
            @else
                <x-forms.input canGate="update" :canResource="$storage" required type="password"
                    :label="__('storage.access_key_2')" id="key" />
                <x-forms.input canGate="update" :canResource="$storage" type="password" :label="__('storage.secret_key_2')"
                    id="secret" :required="! $hasSavedSecret"
                    :placeholder="$hasSavedSecret ? 'Saved. Leave empty to keep it.' : ''" />
            @endif
            <x-forms.checkbox canGate="update" :canResource="$storage" id="usePathStyleEndpoint"
                :label="__('storage.use_path_style_urls')"
                :helper="__('storage.turn_this_off_for_providers_that')" />
            <x-forms.checkbox canGate="update" :canResource="$storage" id="skipTlsVerification"
                :label="__('storage.skip_tls_certificate_verification')"
                :helper="__('storage.turn_this_on_only_for_an')" />
            @else
                <div class="lg:col-span-2">
                    @if ($storage->type === App\Enums\BackupStorageType::Webdav)
                        @can('update', $storage)
                            <x-forms.domain-input id="endpointParts" errorId="endpoint" host-label="Host"
                                host-placeholder="cloud.example.com" port-placeholder="443"
                    path-placeholder="/remote.php/dav/files/USER/backups"
                    path-helper="The path of the backup directory on the WebDAV server, for example /remote.php/dav/files/USER/backups for Nextcloud." />
                        @else
                            <x-forms.input :label="__('common.url')" :value="$endpoint" disabled />
                        @endcan
                    @else
                        @include('livewire.storage.server-endpoint-fields', [
                            'defaultPort' => $storage->type->defaultPort(),
                            'disabled' => auth()->user()?->cannot('update', $storage),
                        ])
                    @endif
                </div>
                @if ($isPasswordHiddenForMember)
                    <x-forms.input :label="__('common.username')" disabled value="Hidden (only admins can view)" />
                    <x-forms.input :label="__('common.password')" disabled value="Hidden (only admins can view)" />
                @elseif ($storage->type === App\Enums\BackupStorageType::Sftp)
                    <x-forms.input canGate="update" :canResource="$storage" required :label="__('common.username')" id="key"
                        autocomplete="off" />
                    <div class="lg:col-span-2">
                        @include('livewire.storage.sftp-login-fields', [
                            'disabled' => auth()->user()?->cannot('update', $storage),
                        ])
                    </div>
                @else
                    <x-forms.input canGate="update" :canResource="$storage" required :label="__('common.username')" id="key"
                        autocomplete="off" />
                    <x-forms.input canGate="update" :canResource="$storage" type="password" :label="__('common.password')"
                        id="secret" :required="! $hasSavedSecret"
                        :placeholder="$hasSavedSecret ? 'Saved. Leave empty to keep it.' : ''" />
                @endif
                @if ($storage->type === App\Enums\BackupStorageType::Sftp)
                    <div class="flex items-end gap-2 lg:col-span-2">
                        <x-forms.input :label="__('storage.host_key_fingerprint')" disabled
                            :value="$storage->sftpHostKeyFingerprint() ?? 'Not saved yet. Validate the connection to save it.'"
                            :helper="__('storage.coolify_saves_the_host_key_of')" />
                        @can('update', $storage)
                            @if ($storage->sftp_host_key)
                                <x-forms.button type="button" wire:click="resetHostKey">{{ __('storage.reset_host_key') }}</x-forms.button>
                            @endif
                        @endcan
                    </div>
                @endif
            @endif
        </div>
    </x-application.settings-section>
</form>
