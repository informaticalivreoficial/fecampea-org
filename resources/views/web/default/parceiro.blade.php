@extends("web.{$configuracoes->template}.master.master")

@section('content')
<div class="container">
    <div class="pageContentArea clearfix">
        <main style="width: 100%;">
            <article class="single-article clearfix">
                <figure>
                    <img src="{{ $parceiro->cover() }}" alt="{{ $parceiro->name }}">
                </figure>

                <header>
                    <h3 style="width: 100%;">{{ $parceiro->name }}</h3>
                </header>

                <div class="row">
                    <div class="col-sm-12">{!! $parceiro->content !!}</div>
                </div>

                <div class="row">
                    <div class="col-sm-6">
                        <section class="widget widget_author">
                            <p><b>Contato</b></p>

                            @if ($parceiro->telefone)
                                <p>Telefone: {{ $parceiro->telefone }}</p>
                            @endif
                            @if ($parceiro->celular)
                                <p>Celular: {{ $parceiro->celular }}</p>
                            @endif
                            @if ($parceiro->whatsapp)
                                <p>WhatsApp: {{ $parceiro->whatsapp }}</p>
                            @endif
                            @if ($parceiro->email)
                                <p>E-mail: <a href="mailto:{{ $parceiro->email }}">{{ $parceiro->email }}</a></p>
                            @endif
                            @if ($parceiro->link)
                                <p><a href="{{ $parceiro->link }}" target="_blank" rel="noopener">Visitar site</a></p>
                            @endif
                        </section>
                    </div>

                    <div class="col-sm-6">
                        <section class="widget widget_author">
                            <p><b>Endereço</b></p>

                            @if ($parceiro->rua)
                                <p>{{ $parceiro->rua }}{{ $parceiro->num ? ', ' . $parceiro->num : '' }} {{ $parceiro->complemento }}</p>
                            @endif
                            @if ($parceiro->bairro)
                                <p>{{ $parceiro->bairro }}</p>
                            @endif
                            @if ($parceiro->cidade)
                                <p>{{ $parceiro->cidade }}{{ $parceiro->uf ? '/' . $parceiro->uf : '' }}</p>
                            @endif
                            @if ($parceiro->cep)
                                <p>CEP: {{ $parceiro->cep }}</p>
                            @endif
                        </section>
                    </div>
                </div>

                @if ($parceiro->images()->get()->count())
                    <div class="row">
                        @foreach ($parceiro->images()->get() as $image)
                            <figure style="float:left;padding-left:10px;padding-top:10px;margin-bottom:20px;">
                                <a href="{{ $image->url_image }}" rel="shadowbox[Galeria]">
                                    <img width="150" src="{{ $image->url_cropped }}" alt="{{ $parceiro->name }}">
                                </a>
                            </figure>
                        @endforeach
                    </div>
                @endif
            </article>
        </main>
    </div>
</div>
@endsection

@section('css')
    <link rel="stylesheet" href="{{ url('frontend/assets/js/shadowbox/shadowbox.css') }}" />
@endsection

@section('js')
    <script src="{{ url('frontend/assets/js/shadowbox/shadowbox.js') }}"></script>
    <script>
        Shadowbox.init({
            language: 'pt',
            players: ['img', 'html', 'iframe', 'qt', 'swf', 'flv'],
        });
    </script>
@endsection
