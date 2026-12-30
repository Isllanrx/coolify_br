<?php

namespace App\Livewire\Project\Database;

use App\Actions\Database\StartDatabaseImport;
use App\Models\S3Storage;
use App\Models\Server;
use App\Models\ServiceDatabase;
use App\Models\StandaloneClickhouse;
use App\Models\StandaloneDragonfly;
use App\Models\StandaloneKeydb;
use App\Models\StandaloneRedis;
use App\Models\StandaloneSqlite;
use App\Support\DatabaseImport\DatabaseImportCommandBuilder;
use App\Support\DatabaseImport\DatabaseImportException;
use App\Support\DatabaseImport\DatabaseImportSource;
use App\Support\ValidationPatterns;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Storage;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Locked;
use Livewire\Component;

class ImportForm extends Component
{
    use AuthorizesRequests;

    /**
     * Validate that a string is safe for use as an S3 bucket name.
     */
    private function validateBucketName(string $bucket): bool
    {
        return ValidationPatterns::isValidS3BucketName($bucket);
    }

    /**
     * Validate that a string is safe for use as an S3 path.
     * Allows alphanumerics, dots, dashes, underscores, slashes, and common file characters.
     */
    private function validateS3Path(string $path): bool
    {
        // Must not be empty
        if (empty($path)) {
            return false;
        }

        // Must not contain dangerous shell metacharacters or command injection patterns
        $dangerousPatterns = [
            '..', // Directory traversal
            '$(', // Command substitution
            '`',  // Backtick command substitution
            '|',  // Pipe
            ';',  // Command separator
            '&',  // Background/AND
            '>',  // Redirect
            '<',  // Redirect
            "\n", // Newline
            "\r", // Carriage return
            "\0", // Null byte
            "'",  // Single quote
            '"',  // Double quote
            '\\', // Backslash
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (str_contains($path, $pattern)) {
                return false;
            }
        }

        // Allow alphanumerics, dots, dashes, underscores, slashes, spaces, plus, equals, at
        return preg_match('/^[a-zA-Z0-9.\-_\/\s+@=]+$/', $path) === 1;
    }

    /**
     * Validate that a string is safe for use as a file path on the server.
     */
    private function validateServerPath(string $path): bool
    {
        // Must be an absolute path
        if (! str_starts_with($path, '/')) {
            return false;
        }

        // Must not contain dangerous shell metacharacters or command injection patterns
        $dangerousPatterns = [
            '..', // Directory traversal
            '$(', // Command substitution
            '`',  // Backtick command substitution
            '|',  // Pipe
            ';',  // Command separator
            '&',  // Background/AND
            '>',  // Redirect
            '<',  // Redirect
            "\n", // Newline
            "\r", // Carriage return
            "\0", // Null byte
            "'",  // Single quote
            '"',  // Double quote
            '\\', // Backslash
        ];

        foreach ($dangerousPatterns as $pattern) {
            if (str_contains($path, $pattern)) {
                return false;
            }
        }

        // Allow alphanumerics, dots, dashes, underscores, slashes, and spaces
        return preg_match('/^[a-zA-Z0-9.\-_\/\s]+$/', $path) === 1;
    }

    public bool $unsupported = false;

    // Store IDs instead of models for proper Livewire serialization
    #[Locked]
    public ?int $resourceId = null;

    #[Locked]
    public ?string $resourceType = null;

    #[Locked]
    public ?int $serverId = null;

    // View-friendly properties to avoid computed property access in Blade
    #[Locked]
    public string $resourceUuid = '';

    public string $resourceStatus = '';

    #[Locked]
    public string $resourceDbType = '';

    public array $containers = [];

    public bool $scpInProgress = false;

    public bool $importRunning = false;

    public ?string $filename = null;

    public ?string $filesize = null;

    public bool $isUploading = false;

    public int $progress = 0;

    public bool $error = false;

    #[Locked]
    public string $container;

    public array $importCommands = [];

    public bool $dumpAll = false;

    public bool $replaceExisting = false;

    /**
     * PostgreSQL archives: restore owners and privileges instead of skipping them.
     */
    public bool $keepOwners = false;

    /**
     * MySQL and MariaDB all-databases backups: also restore the system databases (users, passwords and privileges).
     */
    public bool $restoreMysqlUsers = false;

    /**
     * SQLite: the database file to restore into. Always one of the database's own files.
     */
    public ?string $sqliteDatabase = null;

    public string $restoreCommandText = '';

    public string $customLocation = '';

    /**
     * The file source the user selected: 'upload' after a completed upload, 'server' after a checked server path.
     * Only the server sets it, so an import never falls back to an older upload.
     */
    #[Locked]
    public ?string $fileSource = null;

    public ?int $activityId = null;

    // S3 Restore properties
    public array $availableS3Storages = [];

    public ?int $s3StorageId = null;

    public string $s3Path = '';

    public ?int $s3FileSize = null;

    #[Computed]
    public function resource()
    {
        if ($this->resourceId === null || $this->resourceType === null) {
            return null;
        }

        return $this->resourceType::find($this->resourceId);
    }

    /**
     * @return list<string>
     */
    #[Computed]
    public function sqliteDatabaseFiles(): array
    {
        return $this->resource instanceof StandaloneSqlite ? $this->resource->databaseFiles() : [];
    }

    #[Computed]
    public function server()
    {
        if ($this->serverId === null) {
            return null;
        }

        return Server::query()->where('team_id', $this->resourceTeamId())->find($this->serverId);
    }

    /**
     * Team of the loaded database. The session team can differ: a user can switch teams in
     * another tab while this form stays open.
     */
    private function resourceTeamId(): ?int
    {
        return $this->resource?->team()?->id;
    }

    protected $listeners = [
        'slideOverClosed' => 'resetActivityId',
    ];

    public function resetActivityId()
    {
        $this->activityId = null;
    }

    public function mount(Model $resource): void
    {
        $this->loadResource($resource);
        $this->loadAvailableS3Storages();
        $this->initializeRestoreOptions();
    }

    protected function initializeRestoreOptions(): void
    {
        $this->sqliteDatabase = $this->sqliteDatabaseFiles[0] ?? null;
        $this->refreshRestoreCommandText();
    }

    public function updatedDumpAll(): void
    {
        $this->refreshRestoreCommandText();
    }

    public function updatedReplaceExisting(): void
    {
        $this->refreshRestoreCommandText();
    }

    public function updatedKeepOwners(): void
    {
        $this->refreshRestoreCommandText();
    }

    public function updatedRestoreMysqlUsers(): void
    {
        $this->refreshRestoreCommandText();
    }

    public function updatedSqliteDatabase(): void
    {
        if (! in_array($this->sqliteDatabase, $this->sqliteDatabaseFiles, true)) {
            $this->sqliteDatabase = $this->sqliteDatabaseFiles[0] ?? null;
        }
        $this->refreshRestoreCommandText();
    }

    /**
     * Preselects the SQLite file whose name matches the chosen backup, else the first file.
     */
    public function selectSqliteDatabaseFor(?string $backupName = null): void
    {
        if (! $this->resource instanceof StandaloneSqlite) {
            return;
        }
        $this->sqliteDatabase = $this->resource->defaultRestoreFile($backupName);
        $this->refreshRestoreCommandText();
    }

    /**
     * Shows the exact script the import runs, so the confirmation matches the restore.
     */
    private function refreshRestoreCommandText(): void
    {
        $commands = app(DatabaseImportCommandBuilder::class);

        try {
            $this->restoreCommandText = $this->resource && $commands->supports($this->resource)
                ? $commands->buildRestoreCommand($this->resource, '<temp_backup_file>', $this->dumpAll, $this->replaceExisting, $this->keepOwners, $this->sqliteDatabase, $this->restoreMysqlUsers)
                : '';
        } catch (\InvalidArgumentException) {
            $this->restoreCommandText = '';
        }
    }

    private function loadResource(Model $resource): void
    {
        $this->containers = [];

        $this->authorize('view', $resource);

        // Store IDs for Livewire serialization
        $this->resourceId = $resource->id;
        $this->resourceType = get_class($resource);

        // Store view-friendly properties
        $this->resourceStatus = $resource->status ?? '';

        // Handle ServiceDatabase server access differently
        if ($resource->getMorphClass() === ServiceDatabase::class) {
            $server = $resource->service?->server;
            if (! $server) {
                abort(404, 'Server not found for this service database.');
            }
            $this->serverId = $server->id;
            $this->container = $resource->name.'-'.$resource->service->uuid;
            $this->resourceUuid = $resource->uuid; // Use ServiceDatabase's own UUID

            // Determine database type for ServiceDatabase
            $dbType = $resource->databaseType();
            if (str_contains($dbType, 'postgres')) {
                $this->resourceDbType = 'standalone-postgresql';
            } elseif (str_contains($dbType, 'mysql')) {
                $this->resourceDbType = 'standalone-mysql';
            } elseif (str_contains($dbType, 'mariadb')) {
                $this->resourceDbType = 'standalone-mariadb';
            } elseif (str_contains($dbType, 'mongo')) {
                $this->resourceDbType = 'standalone-mongodb';
            } else {
                $this->resourceDbType = $dbType;
            }
        } else {
            $server = $resource->destination?->server;
            if (! $server) {
                abort(404, 'Server not found for this database.');
            }
            $this->serverId = $server->id;
            $this->container = $resource->uuid;
            $this->resourceUuid = $resource->uuid;
            $this->resourceDbType = $resource->type();
        }

        if (str($resource->status)->startsWith('running')) {
            $this->containers[] = $this->container;
        }

        if (
            $resource->getMorphClass() === StandaloneRedis::class ||
            $resource->getMorphClass() === StandaloneKeydb::class ||
            $resource->getMorphClass() === StandaloneDragonfly::class ||
            $resource->getMorphClass() === StandaloneClickhouse::class
        ) {
            $this->unsupported = true;
        }

        // Mark unsupported ServiceDatabase types (Redis, KeyDB, etc.)
        if ($resource->getMorphClass() === ServiceDatabase::class) {
            $dbType = $resource->databaseType();
            if (str_contains($dbType, 'redis') || str_contains($dbType, 'keydb') ||
                str_contains($dbType, 'dragonfly') || str_contains($dbType, 'clickhouse')) {
                $this->unsupported = true;
            }
        }
    }

    public function checkFile()
    {
        $this->authorize('update', $this->resource);

        if (filled($this->customLocation)) {
            // Validate the custom location to prevent command injection
            if (! $this->validateServerPath($this->customLocation)) {
                $this->dispatch('error', __('database.invalid_file_path_path_must_be'));

                return;
            }

            if (! StartDatabaseImport::allowsSourcePath($this->resource, $this->customLocation)) {
                $this->dispatch('error', StartDatabaseImport::OWN_BACKUPS_ONLY_MESSAGE);

                return;
            }

            if (! $this->server) {
                $this->dispatch('error', __('database.server_not_found_please_refresh_the'));

                return;
            }

            try {
                if (! $this->serverFileExists($this->customLocation)) {
                    $this->dispatch('error', __('database.the_file_does_not_exist_or'));

                    return;
                }
                $this->filename = $this->customLocation;
                $this->fileSource = 'server';
                $this->discardStagedUpload();
                $this->selectSqliteDatabaseFor($this->customLocation);
                $this->dispatch('success', __('database.the_file_exists'));
            } catch (\Throwable $e) {
                return handleError($e, $this);
            }
        }
    }

    public function updatedCustomLocation(): void
    {
        if ($this->fileSource === 'server') {
            $this->fileSource = null;
        }
    }

    /**
     * Called by the upload form after an upload is complete.
     */
    public function selectUploadedFile(string $name): void
    {
        $this->authorize('update', $this->resource);

        if (! Storage::exists($this->stagedUploadPath())) {
            $this->fileSource = null;
            $this->dispatch('error', __('database.the_uploaded_file_was_not_found'));

            return;
        }

        $this->fileSource = 'upload';
        $this->customLocation = '';
        $this->selectSqliteDatabaseFor($name);
    }

    private function stagedUploadPath(): string
    {
        return "upload/{$this->resourceTeamId()}/{$this->resource->uuid}/restore";
    }

    /**
     * Delete an upload that was not imported when the user selects another source. Skipped while
     * an import of this database runs, because that import can still copy the upload.
     */
    private function discardStagedUpload(): void
    {
        $lock = Cache::lock(StartDatabaseImport::lockKey($this->resource->uuid), 60);
        if (! $lock->get()) {
            return;
        }

        try {
            Storage::delete($this->stagedUploadPath());
        } finally {
            $lock->release();
        }
    }

    protected function serverFileExists(string $path): bool
    {
        $escapedPath = escapeshellarg($path);

        return filled(instant_remote_process(["ls -l {$escapedPath}"], $this->server, throwError: false));
    }

    public function runImport(string $password = ''): bool|string
    {
        if (! verifyPasswordConfirmation($password, $this)) {
            return __('common.the_provided_password_is_incorrect');
        }

        $this->authorize('update', $this->resource);

        if (! ValidationPatterns::isValidContainerName($this->container)) {
            $this->dispatch('error', __('project.invalid_container_name'));

            return true;
        }

        if (! in_array($this->fileSource, ['upload', 'server'], true)) {
            $this->dispatch('error', __('database.please_select_a_file_to_import'));

            return true;
        }

        if (! $this->server) {
            $this->dispatch('error', __('database.server_not_found_please_refresh_the'));

            return true;
        }

        try {
            $this->importRunning = true;
            if ($this->fileSource === 'server') {
                $this->discardStagedUpload();
            }
            $source = $this->fileSource === 'upload'
                ? new DatabaseImportSource('upload', dumpAll: $this->dumpAll, replaceExisting: $this->replaceExisting, keepOwners: $this->keepOwners, sqliteDatabase: $this->sqliteDatabase, restoreMysqlUsers: $this->restoreMysqlUsers)
                : new DatabaseImportSource('server', path: $this->customLocation, dumpAll: $this->dumpAll, replaceExisting: $this->replaceExisting, keepOwners: $this->keepOwners, sqliteDatabase: $this->sqliteDatabase, restoreMysqlUsers: $this->restoreMysqlUsers);
            $activity = StartDatabaseImport::run($this->resource, $source, (int) $this->resourceTeamId());
            $this->activityId = $activity->id;
            $this->dispatch('activityMonitor', $activity->id);
            $this->dispatch('databaserestore');
            auditLog('ui.database.import_started', [
                'team_id' => $this->resource->team()?->id,
                'database_uuid' => $this->resource->uuid,
                'database_name' => $this->resource->name,
                'source' => 'file',
                'replace_existing' => $this->replaceExisting,
            ]);
        } catch (DatabaseImportException $e) {
            $this->importRunning = false;
            $this->dispatch('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->importRunning = false;
            handleError($e, $this);

            return true;
        } finally {
            $this->filename = null;
            $this->fileSource = null;
            $this->importCommands = [];
        }

        return true;
    }

    public function loadAvailableS3Storages()
    {
        // Updates skip mount(): the database can be deleted, or the access to it revoked, while the form is open.
        $teamId = $this->resourceTeamId();
        if ($teamId === null) {
            $this->availableS3Storages = [];

            return;
        }
        $this->authorize('view', $this->resource);

        try {
            $this->availableS3Storages = S3Storage::ownedByCurrentTeamAPI($teamId, ['id', 'name', 'description'])
                ->where('is_usable', true)
                ->get()
                ->map(fn ($s) => ['id' => $s->id, 'name' => $s->name, 'description' => $s->description])
                ->toArray();
        } catch (\Throwable $e) {
            $this->availableS3Storages = [];
        }
    }

    public function updatedS3Path($value)
    {
        // Reset validation state when path changes
        $this->s3FileSize = null;

        // Ensure path starts with a slash
        if ($value !== null && $value !== '') {
            $this->s3Path = str($value)->trim()->start('/')->value();
        }
    }

    public function updatedS3StorageId()
    {
        // Reset validation state when storage changes
        $this->s3FileSize = null;
    }

    public function checkS3File()
    {
        $this->authorize('update', $this->resource);

        if (! $this->s3StorageId) {
            $this->dispatch('error', __('database.please_select_a_storage'));

            return;
        }

        if (blank($this->s3Path)) {
            $this->dispatch('error', __('database.please_provide_a_file_path'));

            return;
        }

        // Clean the path (remove leading slash if present)
        $cleanPath = ltrim($this->s3Path, '/');

        // Validate the S3 path early to prevent command injection in subsequent operations
        if (! $this->validateS3Path($cleanPath)) {
            $this->dispatch('error', __('database.invalid_file_path_path_must_contain'));

            return;
        }

        if (! StartDatabaseImport::allowsSourcePath($this->resource, $cleanPath)) {
            $this->dispatch('error', StartDatabaseImport::OWN_BACKUPS_ONLY_MESSAGE);

            return;
        }

        try {
            $s3Storage = S3Storage::ownedByCurrentTeamAPI((int) $this->resourceTeamId())->findOrFail($this->s3StorageId);

            // Validate bucket name early
            if ($s3Storage->isS3() && ! $this->validateBucketName($s3Storage->bucket)) {
                $this->dispatch('error', __('database.invalid_s3_bucket_name_bucket_name'));

                return;
            }

            // Before testConnection(), which saves the host key of an SFTP storage in memory only.
            $disk = $s3Storage->filesystem();
            $s3Storage->testConnection();

            // Check if file exists
            if (! $disk->exists($cleanPath)) {
                $this->dispatch('error', __('database.file_not_found_in_the_storage'));

                return;
            }

            // Get file size
            $this->s3FileSize = $disk->size($cleanPath);
            $this->selectSqliteDatabaseFor($cleanPath);

            $this->dispatch('success', __('database.file_found_in_the_storage_size', ['s3_file_size' => formatBytes($this->s3FileSize)]));
        } catch (\Throwable $e) {
            $this->s3FileSize = null;

            return handleError($e, $this);
        }
    }

    public function restoreFromS3(string $password = ''): bool|string
    {
        if (! verifyPasswordConfirmation($password, $this)) {
            return __('common.the_provided_password_is_incorrect');
        }

        $this->authorize('update', $this->resource);

        if (! ValidationPatterns::isValidContainerName($this->container)) {
            $this->dispatch('error', __('project.invalid_container_name'));

            return true;
        }

        if (! $this->s3StorageId || blank($this->s3Path)) {
            $this->dispatch('error', __('database.please_select_a_storage_and_provide'));

            return true;
        }

        if (is_null($this->s3FileSize)) {
            $this->dispatch('error', __('database.please_check_the_file_first_by'));

            return true;
        }

        if (! $this->server) {
            $this->dispatch('error', __('database.server_not_found_please_refresh_the'));

            return true;
        }

        try {
            $this->importRunning = true;
            $this->discardStagedUpload();
            $source = new DatabaseImportSource('s3', path: $this->s3Path, s3StorageUuid: (string) $this->s3StorageId, dumpAll: $this->dumpAll, replaceExisting: $this->replaceExisting, keepOwners: $this->keepOwners, sqliteDatabase: $this->sqliteDatabase, restoreMysqlUsers: $this->restoreMysqlUsers);
            $activity = StartDatabaseImport::run($this->resource, $source, (int) $this->resourceTeamId());
            $this->activityId = $activity->id;
            $this->dispatch('activityMonitor', $activity->id);
            $this->dispatch('databaserestore');
            auditLog('ui.database.restore_started', [
                'team_id' => $this->resource->team()?->id,
                'database_uuid' => $this->resource->uuid,
                'database_name' => $this->resource->name,
                'source' => 's3',
                'replace_existing' => $this->replaceExisting,
                'storage_id' => $this->s3StorageId,
            ]);
            $this->dispatch('info', __('database.restoring_database_from_the_storage_progress'));
        } catch (DatabaseImportException $e) {
            $this->importRunning = false;
            $this->dispatch('error', $e->getMessage());
        } catch (\Throwable $e) {
            $this->importRunning = false;
            handleError($e, $this);

            return true;
        }

        return true;
    }

    public function buildRestoreCommand(string $tmpPath): string
    {
        return app(DatabaseImportCommandBuilder::class)->buildRestoreCommand($this->resource, $tmpPath, $this->dumpAll, $this->replaceExisting, $this->keepOwners, $this->sqliteDatabase, $this->restoreMysqlUsers);
    }
}
