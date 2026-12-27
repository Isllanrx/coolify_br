<div wire:poll.10000ms="refreshStatus" class="flex items-center gap-1">
    <x-status-summary :stop-progress="$stopProgress" :status="$database->status" :title="__('database.database_status')" :healthcheck-url="$healthcheckUrl" />
    <x-application.restart-limit-warning :application="$database" />
</div>
