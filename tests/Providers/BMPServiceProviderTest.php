<?php

use DeptOfScrapyardRobotics\Sensors\BMP\BME280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP280;
use DeptOfScrapyardRobotics\Sensors\BMP\Providers\BMPServiceProvider;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\ConfigPathVessel;
use Voyager\Config\Repository;
use Voyager\NutsAndBolts\ServiceProvider;

it('merges each chip\'s config under the circuits tree, keeping what the app set', function (): void {
    $config = conjureBench(['bmp280' => ['default_config' => 'bench']])['app']->make('config');

    expect($config->get('circuits.bmp280.default_config'))->toBe('bench')
        ->and($config->get('circuits.bme280.configs.i2c.slave'))->toBe(0x76)
        ->and($config->get('circuits.bme280.configs.spi.humidity_oversampling'))->toBe(1)
        ->and($config->get('circuits.bmp280.configs.spi'))->not->toHaveKey('humidity_oversampling');
});

it('has the factories\' parameters as its config keys, with the same defaults', function (string $class, string $protocol, array $left_out): void {
    $config = (require dirname(__DIR__, 2)."/config/{$class::chip()->value}.php")['configs'][$protocol];
    $parameters = (new ReflectionMethod($class, $protocol))->getParameters();
    $names = array_map(fn (ReflectionParameter $parameter): string => $parameter->name, $parameters);

    expect(array_keys($config))->toBe(array_values(array_diff($names, $left_out)));

    foreach ($parameters as $parameter) {
        if ($parameter->isOptional() && array_key_exists($parameter->name, $config) && $parameter->name !== 'humidity_oversampling') {
            expect($config[$parameter->name])->toBe($parameter->getDefaultValue());
        }
    }
})->with([
    [BMP280::class, 'i2c', ['humidity_oversampling', 'boot_now']],
    [BMP280::class, 'spi', ['humidity_oversampling', 'boot_now']],
    [BME280::class, 'i2c', ['boot_now']],
    [BME280::class, 'spi', ['boot_now']],
]);

it('publishes both configs into config/circuits under the bmp-config tag', function (): void {
    conjureBench([]);
    $root = dirname(__DIR__, 2).'/config';

    expect(ServiceProvider::pathsToPublish(BMPServiceProvider::class, 'bmp-config'))->toBe([
        "{$root}/bmp280.php" => '/app/config/circuits/bmp280.php',
        "{$root}/bme280.php" => '/app/config/circuits/bme280.php',
    ]);
});

it('adds both chips to the circuit catalog when one is bound, and boots without one', function (): void {
    $bare = new ConfigPathVessel;
    $bare->registerInstance('config', new Repository);
    $provider = new BMPServiceProvider($bare);
    $provider->register();
    $provider->boot();

    expect(conjureBench([])['app']->make('circuit')->listCircuits())->toBe(['bmp280' => BMP280::class, 'bme280' => BME280::class])
        ->and($bare->isBound('circuit'))->toBeFalse();
});
