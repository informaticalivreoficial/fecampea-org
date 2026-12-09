<?php

namespace App\Http\Controllers\Web;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;

use App\Models\{
    Post,
    CatPost,
    Parceiro
};
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\Pagination\Paginator;
use App\Services\ConfigService;
use App\Support\Seo;
use Carbon\Carbon;

class WebController extends Controller
{
    protected $configService;
    protected $seo;

    public function __construct(ConfigService $configService)
    {
        $this->configService = $configService;
        $this->seo = new Seo();        
    }

    public function home()
    {
        $noticiasMain = Post::with(['images', 'user', 'categoriaObject'])->orderBy('created_at', 'DESC')->where('tipo', 'artigo')
                        ->postson()
                        ->limit(6)
                        ->get();
        $noticiasSidebar = Post::with(['images', 'user', 'categoriaObject'])->orderBy('created_at', 'DESC')->where('tipo', 'artigo')
                        ->postson()
                        ->skip(6)
                        ->take(7)
                        ->get();
        $noticiasVistos = Post::with(['images', 'user', 'categoriaObject'])->orderByDesc('views')
                        ->where('created_at', '>', Carbon::now()->subMonths(6))
                        ->where('tipo', 'artigo')
                        ->postson()
                        ->limit(3)
                        ->get();
        
        $head = $this->seo->render($this->configService->getConfig()->nomedosite ?? 'Informática Livre',
            $this->configService->getConfig()->descricao ?? 'Informática Livre desenvolvimento de sistemas web desde 2005',
            route('web.home'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        ); 

		return view('web.'.$this->configService->getConfig()->template.'.home',[
            'head' => $head,
            'noticiasMain' => $noticiasMain,
            'noticiasSidebar' => $noticiasSidebar,
            'noticiasVistos' => $noticiasVistos
		]);
    }

    public function quemsomos()
    {
        $paginaQuemSomos = Post::where('tipo', 'pagina')->postson()->where('id', 5)->first();
        $head = $this->seo->render('Quem Somos - ' . $this->configService->getConfig()->nomedosite,
            $this->configService->getConfig()->descricao ?? 'Informática Livre desenvolvimento de sistemas web desde 2005',
            route('web.quemsomos'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );
        return view('web.'.$this->configService->getConfig()->template.'.quem-somos',[
            'head' => $head,
            'paginaQuemSomos' => $paginaQuemSomos
        ]);
    }

    public function politica()
    {
        $head = $this->seo->render('Política de Privacidade - ' . $this->configService->getConfig()->nomedosite ?? 'Informática Livre',
            'Política de Privacidade - ' . $this->configService->getConfig()->nomedosite,
            route('web.politica'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );

        return view('web.'.$this->configService->getConfig()->template.'.politica',[
            'head' => $head
        ]);
    }

    public function artigos()
    {
        $posts = Post::with('images')->orderBy('created_at', 'DESC')->where('tipo', '=', 'artigo')->postson()->paginate(24);
        $categorias = CatPost::orderBy('titulo', 'ASC')->where('tipo', 'artigo')->get();
        $head = $this->seo->render('Blog - ' . $this->configService->getConfig()->nomedosite ?? 'Informática Livre',
            'Blog - ' . $this->configService->getConfig()->nomedosite,
            route('web.blog.artigos'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );
        return view('web.'.$this->configService->getConfig()->template.'.blog.artigos', [
            'head' => $head,
            'posts' => $posts,
            'categorias' => $categorias
        ]);
    }

    public function artigo(Request $request)
    {
        $post = Post::with(['images', 'user'])->where('slug', $request->slug)->postson()->firstOrFail();
        
        $categorias = CatPost::orderBy('titulo', 'ASC')
            ->where('tipo', 'artigo')
            ->get();
        $postsMais = Post::with('images')->orderBy('views', 'DESC')
            ->where('id', '!=', $post->id)
            ->where('tipo', 'artigo')
            ->limit(4)
            ->postson()
            ->get();
        
        $post->increment('views');

        $head = $this->seo->render($post->titulo ?? 'Informática Livre',
            $post->titulo,
            route('web.blog.artigo', ['slug' => $post->slug]),
            $post->cover() ?? $this->configService->getMetaImg()
        );

        return view('web.'.$this->configService->getConfig()->template.'.blog.artigo', [
            'head' => $head,
            'post' => $post,
            'postsMais' => $postsMais,
            'categorias' => $categorias
        ]);
    }

    public function noticia($slug)
    {
        $post = Post::with(['images', 'user'])->where('slug', $slug)->where('tipo', 'noticia')->postson()->firstOrFail();

        $parceiros = Parceiro::orderBy('views', 'DESC')->available()->limit(6)->get();
        
        $postsMais = Post::with('images')->orderBy('views', 'DESC')
            ->where('id', '!=', $post->id)
            ->where('tipo', 'noticia')
            ->limit(6)
            ->postson()
            ->get();        
        
        $post->increment('views');        
        
        $head = $this->seo->render($post->titulo ?? 'Informática Livre',
            $post->titulo,
            route('web.noticia', ['slug' => $post->slug]),
            $post->cover() ?? $this->configService->getMetaImg()
        );

        return view('web.'.$this->configService->getConfig()->template.'.blog.artigo', [
            'head' => $head,
            'post' => $post,
            'parceiros' => $parceiros,
            'postsMais' => $postsMais
        ]);
    }

    public function categoria(Request $request)
    {
        $categoria = CatPost::where('slug', '=', $request->slug)->firstOrFail();
        $posts = Post::with('images')->orderBy('created_at', 'DESC')->where('categoria', '=', $categoria->id)->postson()->paginate(10);
        $type = ($categoria->tipo == 'noticia' ? 'Notícias' : 'Artigos');
        $head = $this->seo->render($categoria->titulo . ' - ' . $type . ' - ' . $this->configService->getConfig()->nomedosite ?? 'Informática Livre',
            $categoria->titulo . ' - Blog - ' . $this->configService->getConfig()->nomedosite,
            route('web.blog.categoria', ['slug' => $request->slug]),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );
        
        return view('web.'.$this->configService->getConfig()->template.'.blog.categoria', [
            'head' => $head,
            'posts' => $posts,
            'categoria' => $categoria,
            'type' => $type,
        ]);
    }

    public function pesquisa(Request $request)
    {
        $search = trim((string) $request->search);
        $resultado = [];

        if ($search !== '') {
            $posts = Post::with('images')
                ->whereIn('tipo', ['pagina', 'artigo', 'noticia'])
                ->where(function ($query) use ($search) {
                    $query->where('content', 'LIKE', '%' . $search . '%')
                        ->orWhere('titulo', 'LIKE', '%' . $search . '%');
                })
                ->postson()
                ->orderByDesc('created_at')
                ->limit(60)
                ->get();

            foreach ($posts as $post) {
                $resultado[] = [
                    'titulo' => $post->titulo,
                    'tipo' => match ($post->tipo) {
                        'pagina' => 'Página',
                        'noticia' => 'Notícia',
                        default => 'Artigo',
                    },
                    'link' => match ($post->tipo) {
                        'pagina' => route('web.pagina', ['slug' => $post->slug]),
                        'noticia' => route('web.noticia', ['slug' => $post->slug]),
                        default => route('web.blog.artigo', ['slug' => $post->slug]),
                    },
                    'desc' => $post->content,
                    'img' => $post->cover(),
                ];
            }
        }

        $head = $this->seo->render('Pesquisa por ' . $search,
            'Pesquisa - ' . $this->configService->getConfig()->nomedosite,
            route('web.pesquisa'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );
        
        $data = $this->paginate($resultado);
        $data->withPath('');

        return view('web.'.$this->configService->getConfig()->template.'.pesquisa',[
            'head' => $head,
            'data' => $data,
            'search' => $search,
        ]);
    }

    /**
     * The attributes that are mass assignable.
     *
     * @var array
     */
    public function paginate($items, $perPage = 25, $page = null, $options = [])
    {
        $page = $page ?: (Paginator::resolveCurrentPage() ?: 1);
        $items = $items instanceof Collection ? $items : Collection::make($items);
        return new LengthAwarePaginator($items->forPage($page, $perPage), $items->count(), $perPage, $page, $options);
    }

    public function pagina($slug)
    {
        $post = Post::with(['images', 'user'])->where('slug', $slug)->where('tipo', 'pagina')->postson()->firstOrFail();
        $post->increment('views');

        $head = $this->seo->render($post->titulo ?? 'Informática Livre',
            $post->titulo,
            route('web.pagina', ['slug' => $post->slug]),
            $post->cover() ?? $this->configService->getMetaImg()
        );

        return view('web.'.$this->configService->getConfig()->template.'.pagina', [
            'head' => $head,
            'post' => $post,
        ]);
    }

    public function noticias()
    {
        $posts = Post::with('images')->orderBy('created_at', 'DESC')->where('tipo', 'noticia')->postson()->paginate(24);
        $categorias = CatPost::orderBy('titulo', 'ASC')->where('tipo', 'noticia')->get();
        $head = $this->seo->render('Notícias - ' . $this->configService->getConfig()->nomedosite,
            'Notícias - ' . $this->configService->getConfig()->nomedosite,
            route('web.noticias'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );

        return view('web.'.$this->configService->getConfig()->template.'.blog.artigos', [
            'head' => $head,
            'posts' => $posts,
            'categorias' => $categorias,
        ]);
    }

    public function parceiros()
    {
        $parceiros = Parceiro::orderBy('name', 'ASC')->available()->paginate(24);
        $head = $this->seo->render('Parceiros - ' . $this->configService->getConfig()->nomedosite,
            'Conheça os parceiros do ' . $this->configService->getConfig()->nomedosite,
            route('web.parceiros'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );

        return view('web.'.$this->configService->getConfig()->template.'.parceiros', [
            'head' => $head,
            'parceiros' => $parceiros,
        ]);
    }

    public function parceiro($slug)
    {
        $parceiro = Parceiro::where('slug', $slug)->available()->firstOrFail();
        $parceiro->increment('views');

        $head = $this->seo->render($parceiro->name . ' - ' . $this->configService->getConfig()->nomedosite,
            strip_tags((string) $parceiro->content),
            route('web.parceiro', ['slug' => $parceiro->slug]),
            $parceiro->cover()
        );

        return view('web.'.$this->configService->getConfig()->template.'.parceiro', [
            'head' => $head,
            'parceiro' => $parceiro,
        ]);
    }
    
    public function atendimento()
    {
        $head = $this->seo->render('Atendimento - ' . $this->configService->getConfig()->nomedosite,
            'Nossa equipe está pronta para melhor atender as demandas de nossos clientes!',
            route('web.atendimento'),
            $this->configService->getMetaImg() ?? 'https://informaticalivre.com/media/metaimg.jpg'
        );        

        return view('web.'.$this->configService->getConfig()->template.'.atendimento', [
            'head' => $head            
        ]);
    }

    public function sitemap()
    {
        try {
            $url = $this->configService->getConfig()->sitemap;
            $data = file_get_contents($url);

            if ($data === false) {
                abort(503, 'Sitemap indisponível no momento.');
            }

            return response($data, 200, ['Content-Type' => 'application/xml']);
        } catch (\Throwable $e) {
            report($e);
            abort(503, 'Sitemap indisponível no momento.');
        }
    }
    
}
