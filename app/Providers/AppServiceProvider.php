<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Google\Client as GoogleClient;
use Google\Service\Drive as GoogleDriveService;
use Illuminate\Filesystem\FilesystemAdapter;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;
use League\Flysystem\Filesystem;
use Masbug\Flysystem\GoogleDriveAdapter;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();

        // Implicitly grant "Super Admin" role all permissions
        // This works in the app by using gate-related functions like auth()->user->can() and @can()
        Gate::before(function ($user, $ability) {
            return $user->hasRole('superadmin') ? true : null;
        });

        // Pulse removed

        Schema::defaultStringLength(191);

        $this->registerGoogleDriveStorageDriver();
    }

    /**
     * Daftarkan driver Storage 'google' untuk integrasi backup Google Drive.
     */
    protected function registerGoogleDriveStorageDriver(): void
    {
        Storage::extend('google', function ($app, array $config) {
            $options = [];

            if (! empty($config['teamDriveId'])) {
                $options['teamDriveId'] = $config['teamDriveId'];
            }

            if (! empty($config['sharedFolderId'])) {
                $options['sharedFolderId'] = $config['sharedFolderId'];
            }

            $client = new GoogleClient;
            $client->setApplicationName((string) config('app.name', 'ERP Backup'));

            if (! empty($config['serviceAccountJson'])) {
                $authConfig = $config['serviceAccountJson'];

                if (is_string($authConfig) && str_starts_with(trim($authConfig), '{')) {
                    $decoded = json_decode($authConfig, true);
                    if (is_array($decoded)) {
                        $authConfig = $decoded;
                    }
                }

                $client->setAuthConfig($authConfig);
                $client->addScope(GoogleDriveService::DRIVE);
            } else {
                $client->setClientId((string) ($config['clientId'] ?? ''));
                $client->setClientSecret((string) ($config['clientSecret'] ?? ''));

                if (! empty($config['refreshToken'])) {
                    $client->refreshToken((string) $config['refreshToken']);
                }
            }

            $service = new GoogleDriveService($client);
            $folder = (string) ($config['folder'] ?? '/');
            $adapter = new GoogleDriveAdapter($service, $folder !== '' ? $folder : '/', $options);
            $driver = new Filesystem($adapter);

            return new FilesystemAdapter($driver, $adapter, $config);
        });
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}
