<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Newsletter;
use App\Models\NewsletterCat;
use App\Models\Post;
use App\Models\User;
use App\Services\AnalyticsService;
use Illuminate\Http\Request;

class AdminController extends Controller
{
    public function home(Request $request, AnalyticsService $analytics)
    {
        $periodo = (int) $request->input('periodo', 180);

        $stats = [
            'usuarios' => [
                'equipe' => User::where('admin', 1)->orWhere('editor', 1)->count(),
                'clientes' => User::where('client', 1)->available()->count(),
                'clientes_inativos' => User::where('client', 1)->unavailable()->count(),
            ],
            'newsletter' => [
                'listas' => NewsletterCat::count(),
                'emails' => Newsletter::count(),
                'envios' => (int) Newsletter::sum('count'),
            ],
            'conteudo' => [
                'noticias' => $this->contentStats('noticia'),
                'artigos' => $this->contentStats('artigo'),
                'paginas' => $this->contentStats('pagina'),
            ],
        ];

        return view('admin.dashboard', [
            'stats' => $stats,
            'analytics' => $analytics->dashboard($periodo),
        ]);
    }

    private function contentStats(string $tipo): array
    {
        $base = Post::where('tipo', $tipo)->postson();

        return [
            'publicados' => (clone $base)->count(),
            'rascunhos' => Post::where('tipo', $tipo)->postsoff()->count(),
            'views' => (int) (clone $base)->sum('views'),
            'top' => (clone $base)
                ->orderByDesc('views')
                ->limit(5)
                ->get(),
        ];
    }
}
