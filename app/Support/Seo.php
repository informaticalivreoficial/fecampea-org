<?php
/**
 * Created by PhpStorm.
 * User: gustavoweb
 * Date: 2019-02-28
 * Time: 11:15
 */

namespace App\Support;

use CoffeeCode\Optimizer\Optimizer;

class Seo
{
    private $optimizer;

    public function __construct()
    {
        $this->optimizer = new Optimizer();

        $this->optimizer->openGraph(
            config('app.site_name', 'Fé Campeã'),
            'pt_BR',
            'article'
        );

        $facebookPage = config('services.facebook.page');
        $facebookAuthor = config('services.facebook.author');
        $facebookApp = config('services.facebook.app_id');

        if (!empty($facebookPage)) {
            $this->optimizer->publisher($facebookPage, $facebookAuthor ?: null);
        }

        // Só inclui o app_id quando ele é realmente um ID numérico.
        if (!empty($facebookApp) && ctype_digit((string) $facebookApp)) {
            $this->optimizer->facebook((string) $facebookApp);
        }
    }

    public function render(string $title, string $description, string $url, string $image, bool $follow = true)
    {
        return $this->optimizer->optimize($title, $description, $url, $image, $follow)->render();
    }
}
