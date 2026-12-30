<?php

namespace App\Notifications\ScheduledTask;

use App\Contracts\ThrottledNotification;
use App\Models\NotificationThrottle;
use App\Models\ScheduledTask;
use App\Notifications\CustomEmailNotification;
use App\Notifications\Dto\DiscordMessage;
use App\Notifications\Dto\PushoverMessage;
use App\Notifications\Dto\SlackMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Messages\MailMessage;

/**
 * Sent on the first failure of a streak, then at most once a day until the task succeeds again.
 * With $disabled, it tells that Coolify disabled the task, and it is always sent.
 */
class TaskFailed extends CustomEmailNotification implements ThrottledNotification
{
    public ?string $url = null;

    public function __construct(public ScheduledTask $task, public string $output, public bool $disabled = false)
    {
        $this->onQueue('high');
        $this->url = $task->url();
    }

    public function mailResource(object $notifiable): ?Model
    {
        return $this->task->application ?? $this->task->service;
    }

    public function mailAbility(): string
    {
        return 'update';
    }

    public function via(object $notifiable): array
    {
        return $notifiable->getEnabledChannels('scheduled_task_failure');
    }

    public function throttleSubject(): ?Model
    {
        return $this->disabled ? null : $this->task;
    }

    public function throttleIntervalMinutes(): int
    {
        return NotificationThrottle::FAILURE_REMINDER_INTERVAL_MINUTES;
    }

    public function title(): string
    {
        return $this->disabled
            ? __('Scheduled task (:p1) was disabled because it keeps failing.', ['p1' => $this->task->name])
            : __('Scheduled task (:p1) failed.', ['p1' => $this->task->name]);
    }

    /**
     * Tells how long the task fails, and what happens next.
     */
    public function streakSummary(): string
    {
        if ($this->disabled) {
            return ($this->task->disabled_reason ?? __('Disabled automatically.')).__(' Fix the task, then enable it again.');
        }

        $failures = (int) $this->task->consecutive_failures;
        $summary = $failures > 1 && $this->task->failing_since
            ? __('It failed :p1 times in a row since :p2 UTC. ', ['p1' => $failures, 'p2' => $this->task->failing_since->toDateTimeString()])
            : '';

        return $summary.__('While it keeps failing, you get at most one notification each day. After :failures failures in a row over more than :hours hours, Coolify disables the task.', ['failures' => ScheduledTask::AUTO_DISABLE_AFTER_FAILURES, 'hours' => ScheduledTask::AUTO_DISABLE_AFTER_HOURS]);
    }

    public function toMail(): MailMessage
    {
        return $this->mail($this->output);
    }

    public function toMailWithoutOutput(object $notifiable): MailMessage
    {
        return $this->mail(null);
    }

    private function mail(?string $output): MailMessage
    {
        $mail = new MailMessage;
        $mail->subject(__('notifications.coolify_action_required_title', ['title' => $this->title()]));
        $mail->view('emails.scheduled-task-failed', [
            'task' => $this->task,
            'url' => $this->url,
            'output' => $output,
            'title' => $this->title(),
            'summary' => $this->streakSummary(),
        ]);

        return $mail;
    }

    public function toDiscord(): DiscordMessage
    {
        $message = new DiscordMessage(
            title: $this->disabled ? ':cross_mark: Scheduled task disabled' : ':cross_mark: Scheduled task failed',
            description: $this->title()."\n\n".$this->streakSummary(),
            color: DiscordMessage::errorColor(),
        );

        if ($this->url) {
            $message->addField(__('notifications.scheduled_task'), '['.__('common.link').']('.$this->url.')');
        }

        return $message;
    }

    public function toTelegram(): array
    {
        $message = __("Coolify: :p1\n\n:p2\n\nOutput: :p3", ['p1' => $this->title(), 'p2' => $this->streakSummary(), 'p3' => $this->output]);
        if ($this->url) {
            $buttons[] = [
                'text' => __('notifications.open_task_in_coolify'),
                'url' => (string) $this->url,
            ];
        }

        return [
            'message' => $message,
        ];
    }

    public function toPushover(): PushoverMessage
    {
        $message = "{$this->title()}<br/>{$this->streakSummary()}<br/>";

        if ($this->output) {
            $message .= '<br/><b>'.__('notifications.error_output').'</b>'.$this->output;
        }

        $buttons = [];
        if ($this->url) {
            $buttons[] = [
                'text' => __('notifications.open_task_in_coolify'),
                'url' => (string) $this->url,
            ];
        }

        return new PushoverMessage(
            title: $this->disabled ? __('Scheduled task disabled') : __('Scheduled task failed'),
            level: 'error',
            message: $message,
            buttons: $buttons,
        );
    }

    public function toSlack(): SlackMessage
    {
        $title = $this->disabled ? __('Scheduled task disabled') : __('Scheduled task failed');
        $description = $this->title()."\n\n".$this->streakSummary();

        if ($this->output) {
            $description .= "\n\n*".__('notifications.error_output').'* '.$this->output;
        }

        if ($this->url) {
            $description .= "\n\n*".__('notifications.task_url').'* '.$this->url;
        }

        return new SlackMessage(
            title: $title,
            description: $description,
            color: SlackMessage::errorColor()
        );
    }

    public function toWebhook(): array
    {
        $data = [
            'success' => false,
            'message' => $this->disabled ? __('Scheduled task disabled') : __('Scheduled task failed'),
            'event' => $this->disabled ? 'task_disabled' : 'task_failed',
            'task_name' => $this->task->name,
            'task_uuid' => $this->task->uuid,
            'output' => $this->output,
            'consecutive_failures' => (int) $this->task->consecutive_failures,
        ];

        if ($this->task->application) {
            $data['application_uuid'] = $this->task->application->uuid;
        } elseif ($this->task->service) {
            $data['service_uuid'] = $this->task->service->uuid;
        }

        if ($this->url) {
            $data['url'] = $this->url;
        }

        return $data;
    }
}
