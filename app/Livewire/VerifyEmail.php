<?php

namespace App\Livewire;

use DanHarrin\LivewireRateLimiting\WithRateLimiting;
use Livewire\Component;

class VerifyEmail extends Component
{
    use WithRateLimiting;

    public function again()
    {
        try {
            $this->rateLimit(1, 300);
            auth()->user()->sendVerificationEmail();
            $this->dispatch('success', __('common.email_verification_link_sent'));
        } catch (\Exception $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        return view('livewire.verify-email');
    }
}
