<?php

namespace App\Livewire\Profile;

use App\Support\UiStack;
use Illuminate\Validation\Rule;
use Illuminate\View\View;
use Livewire\Component;

class Appearance extends Component
{
    /** The interface that this browser uses (UiStack::COOKIE): "livewire" (Classic) or "svelte" (New, alpha). */
    public string $interface = UiStack::LIVEWIRE;

    public string $locale;

    public function mount(): void
    {
        $this->interface = UiStack::preferred(request()) ?? UiStack::LIVEWIRE;
        $this->locale = auth()->user()->preferredLocale() ?? config('app.fallback_locale');
    }

    public function updatedLocale(): void
    {
        $this->validate([
            'locale' => ['required', Rule::in(array_keys(config('app.available_locales')))],
        ]);

        auth()->user()->update(['locale' => $this->locale]);

        $this->redirectRoute('profile.appearance', navigate: true);
    }

    public function render(): View
    {
        return view('livewire.profile.appearance', [
            'localeOptions' => collect(config('app.available_locales'))
                ->map(fn (string $label, string $value) => compact('value', 'label'))
                ->values()
                ->all(),
        ]);
    }
}
