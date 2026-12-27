<div>
    <form wire:submit="login" class="flex flex-col gap-3">
        @if ($server === null)
            <x-forms.listbox id="selectedServers" htmlId="{{ $this->getId() }}-selectedServers" :label="__('common.servers')" required multiple searchable portal
                :placeholder="$serverOptions->isEmpty() ? __('server.no_reachable_server_to_log_in') : __('server.select_servers')"
                :searchPlaceholder="__('server.search_servers_2')" :disabled="$serverOptions->isEmpty()"
                :options="$serverOptions->map(fn ($option) => ['value' => $option->uuid, 'label' => $option->name])->values()->all()" />
        @endif
        @if ($editRegistry === null)
            <x-forms.listbox id="provider" htmlId="{{ $this->getId() }}-provider" :label="__('common.provider')" live portal :options="$providerOptions" />
        @endif
        @if ($preset['hint'])
            <p class="text-[12px] text-neutral-500 dark:text-fg-dim">{{ $preset['hint'] }}</p>
        @endif
        <div class="grid gap-3 md:grid-cols-2">
            <x-forms.input id="registry" :label="__('server.registry')" required :placeholder="$preset['placeholder']"
                :readonly="$editRegistry !== null || $preset['registry'] !== ''" />
            <x-forms.input id="username" :label="__('common.username')" required />
        </div>
        @if ($provider === 'google')
            <x-forms.textarea id="password" :label="__('server.service_account_json_key')" rows="6" required monospace
                wire:key="registry-password-json" />
        @else
            <x-forms.input id="password" type="password" :label="__('common.password_or_token')" required
                wire:key="registry-password-token" />
        @endif
        <p class="text-[12px] text-neutral-500 dark:text-fg-dim">
            {!! __('server.coolify_does_not_save_the_token', ['path' => '<code>~/.docker/config.json</code>']) !!}
        </p>
        <div class="flex justify-end">
            <x-forms.button type="submit" defaultClass="button button-highlighted">
                {{ $editRegistry ? __('server.update_login') : __('server.log_in') }}
            </x-forms.button>
        </div>
    </form>
</div>
