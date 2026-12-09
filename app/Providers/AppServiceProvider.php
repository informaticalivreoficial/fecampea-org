<?php

namespace App\Providers;

use App\Models\CatPost;
use App\Models\Post;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Goutte\Client;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        Schema::defaultStringLength(191);
        Blade::aliasComponent('admin.components.message', 'message');
        Paginator::useBootstrap();

        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        View::composer(['web.*', 'admin.*', 'adminlte::*', 'errors.*', 'errors::*'], function ($view) {
            try {
                $catnoticias = CatPost::where('tipo', 'artigo')
                        ->available()
                        ->whereNotNull('id_pai')
                        ->get();

                $Paginas = Post::where('tipo', 'pagina')
                        ->postson()
                        ->get();

                $crowlerVersiculo = new Client();
                $url  = 'https://www.bibliaon.com/versiculo_do_dia/';
                $versiculo = $crowlerVersiculo->request('GET', $url);

                $configuracoes = \App\Models\Configuracoes::find(1);
                
            } catch (\Throwable $e) {
                $Links = collect();
                $configuracoes = null;
                $catnoticias = collect();
                $Paginas = collect();
                $versiculo = null;
            }

            $view->with([
                'configuracoes' => $configuracoes,
                'catnoticias' => $catnoticias,
                'Paginas' => $Paginas,
                'versiculo' => $versiculo ? $versiculo->filter('.v_dia .color-box p')->text() : null,
            ]);
        });

        

       

        
        View()->share('versiculo', );
        
        
    }
}
