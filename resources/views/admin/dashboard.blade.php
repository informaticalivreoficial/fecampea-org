@extends('adminlte::page')

@section('title', 'Painel de Controle')

@section('content_header')
<div class="row mb-2">
    <div class="col-sm-6">
        <h1 class="m-0 text-dark">Painel de Controle</h1>
    </div>
    <div class="col-sm-6">
        <ol class="breadcrumb float-sm-right">
            <li class="breadcrumb-item"><a href="javascript:void(0)">Início</a></li>
            <li class="breadcrumb-item active">Painel de Controle</li>
        </ol>
    </div>
</div>
@stop

@section('content')

@php
    $totals = $analytics['totals'];
    $previous = $analytics['previous'];
    $variation = $analytics['variation'];
    $periodo = $analytics['period']['days'];
    $duracaoMedia = (int) round($totals['averageSessionDuration']);
    $duracaoFormatada = sprintf('%02d:%02d', intdiv($duracaoMedia, 60), $duracaoMedia % 60);
@endphp

<div class="row">
    <div class="col-12">
        <div class="card card-outline card-teal">
            <div class="card-header">
                <h3 class="card-title"><i class="fab fa-google mr-2"></i>Google Analytics</h3>
                <div class="card-tools">
                    <form method="GET" action="{{ route('home') }}" class="form-inline">
                        <label class="mr-2 mb-0 text-muted small">Período</label>
                        <select name="periodo" class="form-control form-control-sm mr-2" onchange="this.form.submit()">
                            @foreach([7 => 'Últimos 7 dias', 30 => 'Últimos 30 dias', 90 => 'Últimos 90 dias', 180 => 'Últimos 6 meses', 365 => 'Últimos 12 meses', 1825 => 'Histórico completo'] as $dias => $label)
                                <option value="{{ $dias }}" @selected($periodo === $dias)>{{ $label }}</option>
                            @endforeach
                        </select>
                        <a href="{{ route('home', ['periodo' => $periodo]) }}" class="btn btn-sm btn-default" title="Atualizar">
                            <i class="fas fa-sync-alt"></i>
                        </a>
                    </form>
                </div>
            </div>
            <div class="card-body">
                @if(!$analytics['available'])
                    <div class="alert alert-warning mb-0">
                        <h5><i class="fas fa-exclamation-triangle mr-1"></i> Analytics indisponível</h5>
                        <p class="mb-1">{{ $analytics['error'] }}</p>
                        @if($analytics['propertyId'])
                            <small class="text-muted">Property ID: {{ $analytics['propertyId'] }}</small>
                        @endif
                    </div>
                @else
                    <p class="text-muted mb-3">
                        {{ $analytics['period']['label'] }} ({{ $analytics['period']['start'] }} a {{ $analytics['period']['end'] }})
                        @if($analytics['lastRecordedDate'] && $totals['activeUsers'] === 0)
                            <span class="badge badge-warning ml-2">
                                Sem acessos no período. Último registro: {{ $analytics['lastRecordedDate'] }}
                            </span>
                        @endif
                    </p>
                @endif

                <div class="row">
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="info-box bg-gradient-info">
                            <span class="info-box-icon"><i class="fas fa-users"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Usuários ativos</span>
                                <span class="info-box-number">{{ number_format($totals['activeUsers'], 0, ',', '.') }}</span>
                                @if(!is_null($variation['activeUsers']))
                                    <span class="progress-description">
                                        <i class="fas fa-{{ $variation['activeUsers'] >= 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                                        {{ $variation['activeUsers'] >= 0 ? '+' : '' }}{{ number_format($variation['activeUsers'], 1, ',', '.') }}% vs período anterior
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="info-box bg-gradient-success">
                            <span class="info-box-icon"><i class="fas fa-eye"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Visualizações</span>
                                <span class="info-box-number">{{ number_format($totals['pageViews'], 0, ',', '.') }}</span>
                                @if(!is_null($variation['pageViews']))
                                    <span class="progress-description">
                                        <i class="fas fa-{{ $variation['pageViews'] >= 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                                        {{ $variation['pageViews'] >= 0 ? '+' : '' }}{{ number_format($variation['pageViews'], 1, ',', '.') }}% vs período anterior
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="info-box bg-gradient-warning">
                            <span class="info-box-icon"><i class="fas fa-sign-in-alt"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Sessões</span>
                                <span class="info-box-number">{{ number_format($totals['sessions'], 0, ',', '.') }}</span>
                                @if(!is_null($variation['sessions']))
                                    <span class="progress-description">
                                        <i class="fas fa-{{ $variation['sessions'] >= 0 ? 'arrow-up' : 'arrow-down' }}"></i>
                                        {{ $variation['sessions'] >= 0 ? '+' : '' }}{{ number_format($variation['sessions'], 1, ',', '.') }}% vs período anterior
                                    </span>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-12 col-sm-6 col-lg-3">
                        <div class="info-box bg-gradient-teal">
                            <span class="info-box-icon"><i class="fas fa-clock"></i></span>
                            <div class="info-box-content">
                                <span class="info-box-text">Tempo médio / engajamento</span>
                                <span class="info-box-number">{{ $duracaoFormatada }}</span>
                                <span class="progress-description">
                                    {{ number_format($totals['engagementRate'] * 100, 1, ',', '.') }}% de engajamento
                                </span>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-8">
                        <div class="card card-teal">
                            <div class="card-header">
                                <h3 class="card-title">Acessos no período</h3>
                                <div class="card-tools">
                                    <span class="badge badge-success"><i class="fas fa-circle mr-1"></i>Usuários</span>
                                    <span class="badge badge-info"><i class="fas fa-circle mr-1"></i>Visualizações</span>
                                </div>
                            </div>
                            <div class="card-body">
                                <canvas id="accessChart" style="min-height: 280px; height: 280px; max-height: 280px;"></canvas>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card card-teal">
                            <div class="card-header">
                                <h3 class="card-title">Navegadores</h3>
                            </div>
                            <div class="card-body">
                                <canvas id="browserChart" style="min-height: 280px; height: 280px; max-height: 280px;"></canvas>
                            </div>
                        </div>
                    </div>
                </div>

                <div class="row">
                    <div class="col-lg-4">
                        <div class="card card-teal h-100">
                            <div class="card-header">
                                <h3 class="card-title">Usuários agora</h3>
                            </div>
                            <div class="card-body text-center d-flex flex-column justify-content-center">
                                <span class="display-4 text-success">{{ number_format($analytics['realtime'], 0, ',', '.') }}</span>
                                <span class="text-muted">usuários ativos nos últimos 30 minutos</span>
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card card-teal h-100">
                            <div class="card-header">
                                <h3 class="card-title">Países</h3>
                            </div>
                            <div class="card-body p-0">
                                @if(count($analytics['countries']))
                                    <table class="table table-sm mb-0">
                                        <tbody>
                                            @foreach($analytics['countries'] as $pais)
                                                <tr>
                                                    <td>{{ $pais['label'] }}</td>
                                                    <td class="text-right text-muted">{{ number_format($pais['value'], 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="text-muted p-3 mb-0">Sem dados no período.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                    <div class="col-lg-4">
                        <div class="card card-teal h-100">
                            <div class="card-header">
                                <h3 class="card-title">Origens do tráfego</h3>
                            </div>
                            <div class="card-body p-0">
                                @if(count($analytics['referrers']))
                                    <table class="table table-sm mb-0">
                                        <tbody>
                                            @foreach($analytics['referrers'] as $origem)
                                                <tr>
                                                    <td class="text-truncate" style="max-width: 220px;" title="{{ $origem['label'] }}">{{ $origem['label'] }}</td>
                                                    <td class="text-right text-muted">{{ number_format($origem['value'], 0, ',', '.') }}</td>
                                                </tr>
                                            @endforeach
                                        </tbody>
                                    </table>
                                @else
                                    <p class="text-muted p-3 mb-0">Sem dados no período.</p>
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                <div class="card card-teal">
                    <div class="card-header">
                        <h3 class="card-title">Páginas mais visitadas</h3>
                    </div>
                    <div class="card-body p-0">
                        @if(count($analytics['topPages']))
                            <table class="table table-sm table-striped mb-0">
                                <thead>
                                    <tr>
                                        <th>Página</th>
                                        <th class="text-right" style="width: 120px;">Visualizações</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($analytics['topPages'] as $pagina)
                                        <tr>
                                            <td class="text-truncate" style="max-width: 640px;">
                                                <a href="{{ $pagina['url'] }}" target="_blank" rel="noopener">{{ $pagina['title'] }}</a>
                                            </td>
                                            <td class="text-right">{{ number_format($pagina['views'], 0, ',', '.') }}</td>
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        @else
                            <p class="text-muted p-3 mb-0">Sem dados no período.</p>
                        @endif
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>

<div class="row">
    @foreach([
        'noticias' => ['label' => 'Notícias', 'icon' => 'far fa-newspaper', 'color' => 'info', 'route' => 'posts.noticias'],
        'artigos' => ['label' => 'Artigos', 'icon' => 'far fa-pen', 'color' => 'teal', 'route' => 'posts.artigos'],
        'paginas' => ['label' => 'Páginas', 'icon' => 'far fa-file-alt', 'color' => 'purple', 'route' => 'posts.paginas'],
    ] as $tipo => $meta)
        <div class="col-12 col-sm-6 col-xl-3">
            <div class="info-box">
                <span class="info-box-icon bg-{{ $meta['color'] }}">
                    <a href="{{ route($meta['route']) }}" title="{{ $meta['label'] }}"><i class="{{ $meta['icon'] }}"></i></a>
                </span>
                <div class="info-box-content">
                    <span class="info-box-text"><b>{{ $meta['label'] }}</b></span>
                    <span class="info-box-text">Publicados: {{ $stats['conteudo'][$tipo]['publicados'] }}</span>
                    <span class="info-box-text">Rascunhos: {{ $stats['conteudo'][$tipo]['rascunhos'] }}</span>
                    <span class="info-box-text">Visitas: {{ number_format($stats['conteudo'][$tipo]['views'], 0, ',', '.') }}</span>
                </div>
            </div>
        </div>
    @endforeach
    <div class="col-12 col-sm-6 col-xl-3">
        <div class="info-box">
            <span class="info-box-icon bg-success"><i class="far fa-envelope"></i></span>
            <div class="info-box-content">
                <span class="info-box-text"><b>Newsletter</b></span>
                <span class="info-box-text">Listas: {{ $stats['newsletter']['listas'] }}</span>
                <span class="info-box-text">Emails: {{ number_format($stats['newsletter']['emails'], 0, ',', '.') }}</span>
                <span class="info-box-text">Envios: {{ number_format($stats['newsletter']['envios'], 0, ',', '.') }}</span>
            </div>
        </div>
    </div>
</div>

<div class="row">
    <div class="col-lg-4">
        <div class="card card-danger">
            <div class="card-header">
                <h3 class="card-title">Conteúdo publicado</h3>
            </div>
            <div class="card-body">
                <canvas id="contentChart" style="min-height: 220px; height: 220px; max-height: 220px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-danger">
            <div class="card-header">
                <h3 class="card-title">Usuários</h3>
            </div>
            <div class="card-body">
                <canvas id="usersChart" style="min-height: 220px; height: 220px; max-height: 220px;"></canvas>
            </div>
        </div>
    </div>
    <div class="col-lg-4">
        <div class="card card-danger">
            <div class="card-header">
                <h3 class="card-title">Resumo</h3>
            </div>
            <div class="card-body">
                <ul class="list-unstyled mb-0">
                    <li class="mb-2"><i class="fas fa-user-shield text-primary mr-2"></i>Equipe: <b>{{ $stats['usuarios']['equipe'] }}</b></li>
                    <li class="mb-2"><i class="fas fa-user-check text-success mr-2"></i>Clientes ativos: <b>{{ $stats['usuarios']['clientes'] }}</b></li>
                    <li class="mb-2"><i class="fas fa-user-slash text-warning mr-2"></i>Clientes inativos: <b>{{ $stats['usuarios']['clientes_inativos'] }}</b></li>
                    <li><i class="fas fa-envelope-open-text text-info mr-2"></i>Emails na newsletter: <b>{{ number_format($stats['newsletter']['emails'], 0, ',', '.') }}</b></li>
                </ul>
            </div>
        </div>
    </div>
</div>

@foreach([
    'noticias' => ['label' => 'Notícias mais visitadas', 'color' => 'success', 'route' => 'web.noticia'],
    'artigos' => ['label' => 'Artigos mais visitados', 'color' => 'primary', 'route' => 'web.blog.artigo'],
    'paginas' => ['label' => 'Páginas mais visitadas', 'color' => 'info', 'route' => 'web.pagina'],
] as $tipo => $meta)
    @if($stats['conteudo'][$tipo]['top']->count())
        <div class="card">
            <div class="card-header">
                <h3 class="card-title">{{ $meta['label'] }}</h3>
            </div>
            <div class="card-body p-0">
                <table class="table table-sm mb-0">
                    <thead>
                        <tr>
                            <th style="width: 70px;">Foto</th>
                            <th>Título</th>
                            <th style="width: 15%;"></th>
                            <th class="text-center" style="width: 110px;">Visitas</th>
                        </tr>
                    </thead>
                    <tbody>
                        @foreach($stats['conteudo'][$tipo]['top'] as $post)
                            @php
                                $total = $stats['conteudo'][$tipo]['views'];
                                $percent = $total > 0 ? min(100, round(($post->views / $total) * 100, 1)) : 0;
                            @endphp
                            <tr>
                                <td>
                                    <a href="{{ url($post->nocover()) }}" data-title="{{ $post->titulo }}" data-toggle="lightbox">
                                        <img src="{{ url($post->cover()) }}" alt="{{ $post->titulo }}" class="img-size-50">
                                    </a>
                                </td>
                                <td>{{ $post->titulo }}</td>
                                <td>
                                    <div class="progress progress-md">
                                        <div class="progress-bar bg-{{ $meta['color'] }}" style="width: {{ $percent }}%" title="{{ $percent }}%"></div>
                                    </div>
                                </td>
                                <td class="text-center">
                                    <span class="badge bg-{{ $meta['color'] }}">{{ number_format($post->views, 0, ',', '.') }}</span>
                                    <a data-toggle="tooltip" data-placement="top" title="Editar" href="{{ route('posts.edit', ['id' => $post->id]) }}" class="btn btn-xs btn-default ml-2"><i class="fas fa-pen"></i></a>
                                    <a target="_blank" href="{{ route($meta['route'], ['slug' => $post->slug]) }}" class="btn btn-xs btn-info text-white"><i class="fas fa-search"></i></a>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif
@endforeach

@stop

@section('footer')
    <div class="pull-right hidden-xs">
        <b>Versão</b> {{ env('VERSAO_SISTEMA') }}
    </div>
    <strong>Copyright © 2005 - {{ date('Y') }} <a href="https://informaticalivre.com.br">Informática Livre</a>.</strong>
@endsection

@section('css')
<link rel="stylesheet" href="{{ url(asset('backend/plugins/ekko-lightbox/ekko-lightbox.css')) }}">
<style>
    .info-box .info-box-content { line-height: 120%; }
    .info-box.bg-gradient-info, .info-box.bg-gradient-success,
    .info-box.bg-gradient-warning, .info-box.bg-gradient-teal { color: #fff; }
    .info-box.bg-gradient-info .info-box-text,
    .info-box.bg-gradient-info .info-box-number,
    .info-box.bg-gradient-info .progress-description,
    .info-box.bg-gradient-success .info-box-text,
    .info-box.bg-gradient-success .info-box-number,
    .info-box.bg-gradient-success .progress-description,
    .info-box.bg-gradient-warning .info-box-text,
    .info-box.bg-gradient-warning .info-box-number,
    .info-box.bg-gradient-warning .progress-description,
    .info-box.bg-gradient-teal .info-box-text,
    .info-box.bg-gradient-teal .info-box-number,
    .info-box.bg-gradient-teal .progress-description { color: #fff; }
</style>
@endsection

@section('js')
<script src="{{ url(asset('backend/plugins/ekko-lightbox/ekko-lightbox.min.js')) }}"></script>
<script>
$(function () {
    $(document).on('click', '[data-toggle="lightbox"]', function (event) {
        event.preventDefault();
        $(this).ekkoLightbox({ alwaysShowClose: true });
    });
});

document.addEventListener('DOMContentLoaded', function () {
    var data = @json($analytics);
    var content = @json($stats['conteudo']);
    var users = @json($stats['usuarios']);

    if (typeof Chart === 'undefined') {
        return;
    }

    var empty = data.daily.length === 0;
    var labels = empty ? ['Sem dados'] : data.daily.map(function (item) { return item.label; });
    var usersData = empty ? [0] : data.daily.map(function (item) { return item.activeUsers; });
    var viewsData = empty ? [0] : data.daily.map(function (item) { return item.pageViews; });

    var accessCanvas = document.getElementById('accessChart');
    if (accessCanvas) {
        new Chart(accessCanvas.getContext('2d'), {
            type: 'line',
            data: {
                labels: labels,
                datasets: [
                    {
                        label: 'Usuários',
                        data: usersData,
                        borderColor: '#28a745',
                        backgroundColor: 'rgba(40, 167, 69, 0.12)',
                        pointRadius: 2,
                        borderWidth: 2,
                        fill: true,
                    },
                    {
                        label: 'Visualizações',
                        data: viewsData,
                        borderColor: '#17a2b8',
                        backgroundColor: 'rgba(23, 162, 184, 0.08)',
                        pointRadius: 2,
                        borderWidth: 2,
                        fill: true,
                    }
                ]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { display: false },
                scales: {
                    xAxes: [{ gridLines: { display: false }, ticks: { autoSkip: true, maxTicksLimit: 10, maxRotation: 0 } }],
                    yAxes: [{ ticks: { beginAtZero: true, precision: 0 } }]
                },
                tooltips: { mode: 'index', intersect: false }
            }
        });
    }

    var browserCanvas = document.getElementById('browserChart');
    if (browserCanvas) {
        var browserData = data.browsers.length ? data.browsers : [{ label: 'Sem dados', value: 1 }];
        new Chart(browserCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: browserData.map(function (item) { return item.label; }),
                datasets: [{
                    data: browserData.map(function (item) { return item.value; }),
                    backgroundColor: ['#17a2b8', '#28a745', '#ffc107', '#dc3545', '#6f42c1', '#20c997', '#adb5bd'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'bottom' }
            }
        });
    }

    var contentCanvas = document.getElementById('contentChart');
    if (contentCanvas) {
        new Chart(contentCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Notícias', 'Artigos', 'Páginas'],
                datasets: [{
                    data: [content.noticias.publicados, content.artigos.publicados, content.paginas.publicados],
                    backgroundColor: ['#17a2b8', '#20c997', '#6f42c1'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'bottom' }
            }
        });
    }

    var usersCanvas = document.getElementById('usersChart');
    if (usersCanvas) {
        new Chart(usersCanvas.getContext('2d'), {
            type: 'doughnut',
            data: {
                labels: ['Clientes ativos', 'Clientes inativos'],
                datasets: [{
                    data: [users.clientes, users.clientes_inativos],
                    backgroundColor: ['#28a745', '#ffc107'],
                }]
            },
            options: {
                responsive: true,
                maintainAspectRatio: false,
                legend: { position: 'bottom' }
            }
        });
    }
});
</script>
@stop
