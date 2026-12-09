<?=
'<?xml version="1.0" encoding="UTF-8"?>'.PHP_EOL
?>
<rss version="2.0">
    <channel>
        <title><![CDATA[ {{ $configuracoes->nomedosite }} ]]></title>
        <link><![CDATA[ {{url('feed')}} ]]></link>
        <description><![CDATA[ {{ $configuracoes->descricao }} ]]></description>
        <language>pt-br</language>
        <pubDate>{{ now() }}</pubDate>

        @foreach($noticias as $noticia)
            <item>
                <title><![CDATA[{{ $noticia->titulo }}]]></title>
                <link>{{ url('noticia/'.$noticia->slug) }}</link>
                <image>{{ $noticia->cover() }}</image>
                <description><![CDATA[{!! $noticia->getContentWebAttribute() !!}]]></description>
                <category>{{ optional($noticia->categoriaObject)->titulo ?? '' }}</category>
                <author><![CDATA[{{ optional($noticia->userObject)->name ?? 'Redação' }}]]></author>
                <guid>{{ $noticia->id }}</guid>
                <pubDate>{{ $noticia->created_at }}</pubDate>
            </item>
        @endforeach

        @foreach($posts as $post)
            <item>
                <title><![CDATA[{{ $post->titulo }}]]></title>
                <link>{{ url('blog/artigo/'.$post->slug) }}</link>
                <image>{{ $post->cover() }}</image>
                <description><![CDATA[{!! $post->getContentWebAttribute() !!}]]></description>
                <category>{{ optional($post->categoriaObject)->titulo ?? '' }}</category>
                <author><![CDATA[{{ optional($post->userObject)->name ?? 'Redação' }}]]></author>
                <guid>{{ $post->id }}</guid>
                <pubDate>{{ $post->created_at }}</pubDate>
            </item>
        @endforeach

        @foreach($paginas as $pagina)
            <item>
                <title><![CDATA[{{ $pagina->titulo }}]]></title>
                <link>{{ url('pagina/'.$pagina->slug) }}</link>
                <image>{{ $pagina->cover() }}</image>
                <description><![CDATA[{!! $pagina->getContentWebAttribute() !!}]]></description>
                <category>{{ optional($pagina->categoriaObject)->titulo ?? '' }}</category>
                <author><![CDATA[{{ optional($pagina->userObject)->name ?? 'Redação' }}]]></author>
                <guid>{{ $pagina->id }}</guid>
                <pubDate>{{ $pagina->created_at }}</pubDate>
            </item>
        @endforeach
    </channel>
</rss>