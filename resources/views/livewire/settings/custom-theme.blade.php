<div x-data="instanceThemeControls($wire)">
    <x-application.settings-section id="default-theme-section" :title="__('settings.default_theme')"
        :description="__('settings.the_custom_theme_for_users_who')">
        <div class="flex flex-wrap items-center gap-4">
            <template x-if="customTheme">
                <x-theme-controls.swatch theme="customTheme" class="h-12 w-24 shrink-0" />
            </template>
            <p class="min-w-0 flex-1 text-sm text-neutral-600 dark:text-fg-dim">
                @if ($customTheme)
                    <span class="font-mono">{{ $customTheme }}</span>
                @else
                    {{ __('settings.no_default_theme_users_see_the') }}
                @endif
            </p>
            @can('update', instanceSettings())
                <x-forms.button type="button" @click="openCustomDialog()">{{ __('settings.edit_default_theme') }}</x-forms.button>
            @endcan
        </div>
        @error('custom_theme')
            <p class="mt-2 text-xs text-error">{{ $message }}</p>
        @enderror
    </x-application.settings-section>

    <x-theme-controls.custom-dialog
        :description="__('settings.the_default_colors_of_this_instance')" />
</div>
