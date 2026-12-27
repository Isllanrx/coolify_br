<div>
    <x-slot:title>
        {{ __('image_scan.image_scanning_coolify') }}
    </x-slot>

    <x-settings.layout>
        <div class="application-settings-form flex min-w-0 flex-col gap-6">
            <livewire:image-scan.scan-settings scope-type="instance" key="instance-image-scan-settings" />
        </div>
    </x-settings.layout>
</div>
