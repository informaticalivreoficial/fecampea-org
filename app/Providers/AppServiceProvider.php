<?php

namespace App\Providers;

use App\Models\CatPost;
use App\Models\Configuracoes;
use App\Models\Post;
use Goutte\Client;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Symfony\Component\HttpClient\HttpClient;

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

        /*
         * Configurações do site são usadas no frontend e no painel.
         * Cache curto evita uma consulta ao banco em cada request.
         */
        View::composer(['web.*', 'admin.*', 'adminlte::*', 'errors.*', 'errors::*'], function ($view) {
            $view->with('configuracoes', $this->configuracoes());
        });

        /*
         * Dados exclusivos do site público. O layout administrativo não precisa
         * do crawler do versículo nem das listas de navegação do blog.
         */
        View::composer('web.*', function ($view) {
            $view->with([
                'catnoticias' => $this->categoriasDeArtigos(),
                'Paginas' => $this->paginas(),
                'versiculo' => $this->versiculoDoDia(),
            ]);
        });
    }

    private function configuracoes(): ?Configuracoes
    {
        try {
            return Cache::remember('site.configuracoes', now()->addHour(), function () {
                return Configuracoes::find(1);
            });
        } catch (\Throwable $e) {
            Log::warning('Não foi possível carregar as configurações do site: ' . $e->getMessage());

            return null;
        }
    }

    private function categoriasDeArtigos()
    {
        try {
            return Cache::remember('site.categorias_artigos', now()->addHour(), function () {
                return CatPost::where('tipo', 'artigo')
                    ->available()
                    ->whereNotNull('id_pai')
                    ->withCount('posts')
                    ->get();
            });
        } catch (\Throwable $e) {
            Log::warning('Não foi possível carregar as categorias de artigos: ' . $e->getMessage());

            return collect();
        }
    }

    private function paginas()
    {
        try {
            return Cache::remember('site.paginas', now()->addHour(), function () {
                return Post::where('tipo', 'pagina')
                    ->postson()
                    ->get();
            });
        } catch (\Throwable $e) {
            Log::warning('Não foi possível carregar as páginas: ' . $e->getMessage());

            return collect();
        }
    }

    /**
     * O versículo é obtido por scraping. Guardamos em cache para não
     * depender da disponibilidade do site externo a cada visita.
     */
    private function versiculoDoDia(): ?string
    {
        try {
            return Cache::remember('site.versiculo_do_dia', now()->addHours(6), function () {
                $client = new Client(HttpClient::create(['timeout' => 5]));
                $crawler = $client->request('GET', 'https://www.bibliaon.com/versiculo_do_dia/');

                return trim($crawler->filter('.v_dia .color-box p')->text());
            });
        } catch (\Throwable $e) {
            Log::warning('Não foi possível obter o versículo do dia: ' . $e->getMessage());

            return null;
        }
    }
}
