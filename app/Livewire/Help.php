<?php

namespace App\Livewire;

use App\Actions\Help\SendFeedback;
use App\Support\FormRateLimit;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Help extends Component
{
    #[Validate(['required', 'min:10', 'max:1000'])]
    public string $description;

    #[Validate(['required', 'min:3', 'max:600'])]
    public string $subject;

    public function submit()
    {
        try {
            $this->validate();
            if ($error = FormRateLimit::feedback()) {
                $this->dispatch('error', $error);

                return;
            }

            if (! SendFeedback::run(auth()->user(), $this->subject, $this->description)) {
                $this->dispatch('error', __('common.feedback_could_not_be_sent'), __('common.please_try_again_later_or_contact'));

                return;
            }
            $this->dispatch('success', __('common.feedback_sent'), __('common.we_will_get_in_touch_with'));
            $this->reset('description', 'subject');
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        return view('livewire.help')->layout('layouts.app');
    }
}
