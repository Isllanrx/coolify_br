<div>
    <x-slot:title>{{ __('common.appearance') }} | Coolify</x-slot>
    <x-theme-controls />
    <section class="application-settings-section mt-6">
        <div class="application-settings-section-header">
            <div>
                <h2>{{ __('profile.language') }}</h2>
                <p>{{ __('profile.language_description') }}</p>
            </div>
        </div>
        <div class="application-settings-section-body max-w-sm">
            <x-forms.listbox id="locale" live searchable :options="$localeOptions" />
        </div>
    </section>
</div>
