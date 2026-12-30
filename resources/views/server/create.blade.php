<x-layout>
    @if ($private_keys->count() === 0)
        <h1>{{ __('server.create_private_key') }}</h1>
        <div class="subtitle">{{ __('server.you_need_to_create_a_private') }}</div>
        <livewire:private-key.create from="server" />
    @else
        <livewire:server.new.by-ip :private_keys="$private_keys" :limit_reached="$limit_reached" />
    @endif
</x-layout>
