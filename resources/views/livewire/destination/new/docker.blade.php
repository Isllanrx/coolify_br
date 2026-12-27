@can('createAnyResource')
    <div class="w-full">
        <form class="flex w-full flex-col gap-4" wire:submit="submit">
            <div class="grid gap-4 sm:grid-cols-2">
                <x-forms.input id="name" :label="__('common.name')" required />
                <x-forms.input id="network" :label="__('common.network')" required />
            </div>
            <x-forms.listbox id="serverId" :label="__('common.server')" required :live="true" :options="$servers
                ->map(
                    fn($server) => [
                        'value' => (string) $server->id,
                        'label' => $server->name,
                    ],
                )
                ->all()" />
            <div class="flex justify-end border-t border-neutral-200 pt-4 dark:border-white/[0.07]">
                <x-forms.button type="submit" wire:target="submit"
                    class="button-highlighted">
                    {{ __('destination.create_destination') }}
                </x-forms.button>
            </div>
        </form>
    </div>
@else
    <x-callout type="danger" :title="__('common.insufficient_permissions')">
        {{ __('destination.you_dont_have_permission_to_create') }}
    </x-callout>
@endcan
