<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Providers;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;
use Voyager\NutsAndBolts\ServiceProvider;

/**
 * Each chip's wiring config lives under the circuits tree: config('circuits.bmp280'), published to
 * config/circuits/bmp280.php, which the config loader keys the same way.
 */
class BMPServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        foreach (BMPChip::cases() as $chip) {
            $this->mergeConfigFrom($this->config($chip), "circuits.{$chip->value}");
        }
    }

    public function boot(): void
    {
        $this->publishes(array_combine(
            array_map($this->config(...), BMPChip::cases()),
            array_map(fn (BMPChip $chip): string => $this->app->configPath("circuits/{$chip->value}.php"), BMPChip::cases()),
        ), 'bmp-config');

        // With the GPIO catalog installed, each chip is conjurable by slug: app('circuit')->conjure('bmp280').
        if ($this->app->isBound('circuit')) {
            foreach (BMPChip::cases() as $chip) {
                $this->app->make('circuit')->addCircuit($chip->value, $chip->class());
            }
        }
    }

    private function config(BMPChip $chip): string
    {
        return dirname(__DIR__, 2)."/config/{$chip->value}.php";
    }
}
