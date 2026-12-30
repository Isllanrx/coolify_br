<x-layout-simple>
    <x-auth.shell :title="__('common.coolify')" :description="__('common.review_your_invitation_to_join_a')">
        <div class="flex flex-col gap-4">
            <div class="auth-guidance">
                <x-reicon name="teams" class="mt-0.5 size-4 shrink-0" />
                <p>{{ __('common.you_have_been_invited_to_collaborate') }}</p>
            </div>

            <dl class="divide-y divide-neutral-200 rounded-lg border border-neutral-200 text-sm dark:divide-white/10 dark:border-white/10">
                <div class="flex items-center justify-between gap-4 px-3 py-2.5">
                    <dt class="text-neutral-500 dark:text-fg-dim">{{ __('common.team') }}</dt>
                    <dd class="min-w-0 truncate font-medium text-neutral-900 dark:text-white">{{ $team->name }}</dd>
                </div>
                <div class="flex items-center justify-between gap-4 px-3 py-2.5">
                    <dt class="text-neutral-500 dark:text-fg-dim">{{ __('common.role') }}</dt>
                    <dd class="font-medium text-neutral-900 dark:text-white">{{ ucfirst($invitation->role) }}</dd>
                </div>
            </dl>

            @if ($alreadyMember)
                <x-auth.alert type="warning">{{ __('common.you_are_already_a_member_of') }}</x-auth.alert>
            @endif

            <form method="POST" action="{{ $formAction }}">
                @csrf
                @isset($token)
                    <input type="hidden" name="token" value="{{ $token }}">
                @endisset
                <x-forms.button class="w-full justify-center" type="submit" isHighlighted>
                    {{ $alreadyMember ? 'Dismiss invitation' : 'Accept invitation' }}
                </x-forms.button>
            </form>
        </div>
    </x-auth.shell>
</x-layout-simple>
