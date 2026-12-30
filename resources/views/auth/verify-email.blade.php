<x-layout-simple>
    <x-auth.shell :title="__('common.coolify')" :description="__('sign_in.verify_your_email_address_to_activate')">
        <div class="flex flex-col gap-4">
            <div class="auth-guidance">
                <x-reicon name="mail" class="mt-0.5 size-4 shrink-0" />
                <p>{{ __('sign_in.we_sent_a_verification_link_to') }}</p>
            </div>

            <livewire:verify-email />
        </div>

        <x-slot:footer>
            <span class="text-center">
                <span class="block sm:inline">{{ __('sign_in.didn_t_receive_the_email') }}</span>
                <span class="block sm:ml-1 sm:inline">{{ __('sign_in.check_your_spam_folder_or_resend') }}</span>
            </span>
        </x-slot:footer>
    </x-auth.shell>
</x-layout-simple>
