<?php

namespace App\Providers;

use App\View\Composers\Site\FooterComposer;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        Model::preventLazyLoading(! $this->app->isProduction());
        View::composer('components.site.site-footer', FooterComposer::class);
    }
}
