<x-auth.shell :title="__('common.set_a_new_password')"
    :description="__('common.your_password_must_be_updated_before')">
    <form class="flex flex-col gap-4" wire:submit="submit">
        <x-forms.input id="email" type="email" readonly :label="__('common.email')" />
        <x-forms.input id="password" type="password" :copyable="false" autocomplete="new-password" autofocus :label="__('common.new_password')"
            required />
        <x-forms.input id="password_confirmation" type="password" :copyable="false" autocomplete="new-password"
            :label="__('common.confirm_new_password')" required />

        <div class="auth-guidance">
            <x-reicon name="info-circle" class="mt-0.5 size-4 shrink-0" />
            <p>{{ __('common.use_at_least_8_characters_with') }}</p>
        </div>

        <x-forms.button class="w-full justify-center" type="submit" isHighlighted>
            {{ __('common.reset_password') }}
        </x-forms.button>
    </form>
    <x-slot:footer>
        <span>{{ __('common.not_your_account') }}</span>
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="auth-text-link">{{ __('common.log_out') }}</button>
        </form>
    </x-slot:footer>
</x-auth.shell>
