<?php

namespace App\Providers;

use App\Models\User;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void {}

    public function boot(): void
    {
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // Modul 2: deteksi N+1 sejak pengembangan. Pelanggaran dicatat ke log (tidak menjatuhkan aplikasi).
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::handleLazyLoadingViolationUsing(function (Model $model, string $relation) {
            logger()->warning('Lazy loading terdeteksi: '.get_class($model).'::'.$relation);
        });

        // Modul 6: Gate (aturan umum tanpa objek). Aturan per-objek ada di app/Policies.
        Gate::define('kelola-master', fn (User $user) => $user->can('kelola master'));
        Gate::define('lihat-laporan-lengkap', fn (User $user) => $user->can('lihat laporan lengkap'));

        // Modul 7: Transaction pooler Supabase tidak mendukung prepared statement server-side
        // -> aktifkan emulasi (setara mengubah config/database.php pada koneksi 'pgsql').
        config(['database.connections.pgsql.options' => [\PDO::ATTR_EMULATE_PREPARES => true]]);

        // Pembatas laju: API umum + login (anti brute-force) - Modul 6
        RateLimiter::for('api', fn (Request $r) => Limit::perMinute(90)->by($r->user()?->id ?: $r->ip()));
        RateLimiter::for('api-login', fn (Request $r) => Limit::perMinute(5)->by(strtolower((string) $r->input('email')).'|'.$r->ip()));
    }
}
