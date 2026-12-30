<x-application.settings-section :title="__('server.image_scanning')"
    :description="__('server.scan_the_images_on_this_server')">
    <x-forms.listbox id="scan_images" :label="__('server.scan_images_for_vulnerabilities')"
        :helper="__('server.by_default_scans_use_up_to')"
        :options="[
            ['value' => 'off', 'label' => 'Off'],
            ['value' => 'on', 'label' => 'On'],
        ]" />
</x-application.settings-section>
