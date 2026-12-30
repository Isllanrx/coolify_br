<?php

namespace App\Livewire\Project\Database\Mongodb;

use App\Models\StandaloneMongodb;
use App\Traits\HasDatabaseStatusInfo;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class StatusInfo extends Component
{
    use AuthorizesRequests;
    use HasDatabaseStatusInfo;

    public StandaloneMongodb $database;

    protected function databaseLabel(): string
    {
        return 'Mongo';
    }

    protected function sslModeOptions(): array
    {
        return [
            'allow' => ['title' => __('database.allow_insecure_connections'), 'label' => 'allow (insecure)'],
            'prefer' => ['title' => __('database.prefer_secure_connections'), 'label' => 'prefer (secure)'],
            'require' => ['title' => __('database.require_secure_connections'), 'label' => 'require (secure)'],
            'verify-full' => ['title' => __('database.verify_full_certificate'), 'label' => 'verify-full (secure)'],
        ];
    }

    protected function sslModeHelper(): string
    {
        return __('database.choose_the_ssl_verification_mode_for');
    }

    protected function afterRefresh(): void
    {
        $this->sslMode = $this->database->ssl_mode;
    }

    protected function applyExtraSslAttributes(): void
    {
        $this->database->ssl_mode = $this->sslMode;
    }

    public function updatedSslMode(): void
    {
        $this->instantSaveSSL();
    }
}
