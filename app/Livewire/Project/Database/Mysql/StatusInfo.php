<?php

namespace App\Livewire\Project\Database\Mysql;

use App\Models\StandaloneMysql;
use App\Traits\HasDatabaseStatusInfo;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Livewire\Component;

class StatusInfo extends Component
{
    use AuthorizesRequests;
    use HasDatabaseStatusInfo;

    public StandaloneMysql $database;

    protected function databaseLabel(): string
    {
        return 'MySQL';
    }

    protected function sslModeOptions(): array
    {
        return [
            'PREFERRED' => ['title' => __('database.prefer_secure_connections'), 'label' => 'Prefer (secure)'],
            'REQUIRED' => ['title' => __('database.require_secure_connections'), 'label' => 'Require (secure)'],
            'VERIFY_CA' => ['title' => __('database.verify_ca_certificate'), 'label' => 'Verify CA (secure)'],
            'VERIFY_IDENTITY' => ['title' => __('database.verify_full_certificate'), 'label' => 'Verify Full (secure)'],
        ];
    }

    protected function sslModeHelper(): string
    {
        return __('database.choose_the_ssl_verification_mode_for_mysql');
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
