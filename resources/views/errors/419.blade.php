@extends('layouts.base')

@section('body')
    <body class="error-page-body text-black dark:text-inherit">
        <x-toast />
        <x-error-page
            code="419"
            :title="__('errors.419_title')"
            :description="__('errors.419_desc')"
            :show-go-back="false"
            :show-dashboard="false"
            primary-href="/login"
            :primary-label="__('errors.back_to_login')">
            <x-forms.collapsible :title="__('errors.using_a_reverse_proxy_or_cloudflare')" class="error-proxy-help">
                <ul>
                    <li>{!! __('errors.set_your_domain_in_setting_to', ['setting' => '<strong>'.e(__('common.settings')).' &rarr; '.e(__('errors.fqdn')).'</strong>']) !!}</li>
                    <li>{!! __('errors.cloudflare_users_disable_integrity_and_attack', ['integrity' => '<strong>'.e(__('errors.browser_integrity_check')).'</strong>', 'attack' => '<strong>'.e(__('errors.under_attack_mode')).'</strong>']) !!}</li>
                    <li>{!! __('errors.if_you_can_still_access_coolify', ['host' => '<code>localhost</code>']) !!}</li>
                </ul>
            </x-forms.collapsible>
        </x-error-page>
        @livewireScripts
    </body>
@endsection
