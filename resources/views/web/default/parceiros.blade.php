@extends("web.{$configuracoes->template}.master.master")

@section('content')
<div class="container">
    <div class="pageContentArea archive-content">
        <header class="h">
            <h2 style="color: #fff;">Parceiros</h2>
        </header>

        @if ($parceiros->count() > 0)
            <div class="row" style="padding: 3%;">
                @foreach ($parceiros as $parceiro)
                    <div class="col-xs-12 col-sm-6 col-md-4" style="min-height: 320px;">
                        <article style="text-align: center;">
                            <figure>
                                <a href="{{ route('web.parceiro', ['slug' => $parceiro->slug]) }}">
                                    <img style="max-height: 180px;" title="{{ $parceiro->name }}" alt="{{ $parceiro->name }}" src="{{ $parceiro->cover() }}">
                                </a>
                            </figure>
                            <header>
                                <h5>
                                    <a href="{{ route('web.parceiro', ['slug' => $parceiro->slug]) }}">
                                        {{ $parceiro->name }}
                                    </a>
                                </h5>
                            </header>
                            {!! Words($parceiro->content, 18) !!}
                            <b><a href="{{ route('web.parceiro', ['slug' => $parceiro->slug]) }}" class="readMore">Leia+</a></b>
                        </article>
                    </div>
                @endforeach
            </div>

            <div class="row" style="padding: 20px;">
                <div class="col-sm-12">
                    {{ $parceiros->links() }}
                </div>
            </div>
        @else
            <p style="padding: 20px;">Nenhum parceiro cadastrado.</p>
        @endif
    </div>
</div>
@endsection
