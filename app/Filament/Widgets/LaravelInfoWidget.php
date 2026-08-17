<?php

namespace App\Filament\Widgets;

use Composer\InstalledVersions;
use Filament\Widgets\Widget;

class LaravelInfoWidget extends Widget
{
    protected static ?int $sort = -1;

    protected static bool $isLazy = false;

    /**
     * @var view-string
     */
    protected string $view = 'filament.widgets.laravel-info-widget';

    public function getLaravelVersion(): string
    {
        return InstalledVersions::getPrettyVersion('laravel/framework') ?? app()->version();
    }

    public function getPhpVersion(): string
    {
        return PHP_VERSION;
    }
}
