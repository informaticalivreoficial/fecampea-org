<?php

namespace App\Services;

use App\Repositories\ConfigRepository;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Storage;
use App\Support\Cropper;

class ConfigService
{
    protected $configRepository;
    protected $idConfig = 1;
    protected $config;

    public function __construct(ConfigRepository $configRepository)
    {
        $this->configRepository = $configRepository;
    }

    public function getConfig()
    {
        if ($this->config === null) {
            $this->config = $this->configRepository->getConfigById($this->idConfig);
        }

        return $this->config;
    }

    public function getMetaImg()
    {
        $config = $this->getConfig();
        $image = $config->metaimg;
        if (empty($config->metaimg) || !File::exists('../public/storage/' . $image)) {
            return url(asset('backend/assets/images/image.jpg'));
        }
        return Storage::url(Cropper::thumb(
            $config->metaimg,
            (int) config('app.meta_image.width', 800),
            (int) config('app.meta_image.height', 418)
        ));
    }
}