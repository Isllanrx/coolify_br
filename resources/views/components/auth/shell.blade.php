@props([
    'title',
    'description' => null,
])

<section class="auth-shell application-settings-form">
    <div class="auth-shell-content">
        <div class="auth-card">
            <div class="auth-card-heading">
                <img src="/atlas/atlas-claro.png" alt="" width="112" height="112" class="dark:hidden" style="margin: 0 auto 12px" />
                <img src="/atlas/atlas-escuro.png" alt="" width="112" height="112" class="hidden dark:block" style="margin: 0 auto 12px" />
                <h1 style="text-align: center">{{ $title }}</h1>
                @if ($description)
                    <p style="text-align: center; margin-inline: auto">{{ $description }}</p>
                @endif
            </div>

            <div class="auth-card-body">
                {{ $slot }}
            </div>

            @isset($footer)
                <footer class="auth-card-footer">
                    {{ $footer }}
                </footer>
            @endisset
        </div>
    </div>
</section>
