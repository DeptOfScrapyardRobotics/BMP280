<?php

/*
| Proven against FakeBMPChip, the register map as the data sheets give it, behind a fake I2C or SPI bus that logs each
| transaction it is handed. Nothing here touches a bus.
*/

use DeptOfScrapyardRobotics\Sensors\BMP\BMP;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP280;
use DeptOfScrapyardRobotics\Sensors\BMP\Providers\BMPServiceProvider;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\ConfigPathVessel;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPChip;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPOnI2C;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeI2CConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeSPIConnectionDriver;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPI2CTransport;
use GeneralPurposeIO\I2C\I2CConnectionManager;
use GeneralPurposeIO\IntegratedCircuits\CircuitRegistry;
use GeneralPurposeIO\SPI\SPIConnectionManager;
use Voyager\Config\Repository;
use Voyager\Vessel\ControlPanel;

/*
| A Venusian app's core defines config() over the container's config repository;
| CircuitRegistry::conjure() calls it. A package suite has no core, so this
| stands in for it the same way.
*/
if (! function_exists('config')) {
    function config(array|string|null $key = null, mixed $default = null): mixed
    {
        $config = ControlPanel::getInstance()->make('config');

        return match (true) {
            is_null($key) => $config,
            is_array($key) => $config->set($key),
            default => $config->get($key, $default),
        };
    }
}

/**
 * The shared container as an app sets it up, with $circuits as its wiring: config, the circuit catalog, the I2C and SPI
 * managers, each with a 'fake' driver, and the package's provider booted.
 *
 * @return array{i2c: FakeI2CConnectionDriver, spi: FakeSPIConnectionDriver, app: ConfigPathVessel}
 */
function conjureBench(array $circuits): array
{
    $app = new ConfigPathVessel;
    $app->registerInstance('config', new Repository(['circuits' => $circuits]));
    $app->registerInstance('circuit', new CircuitRegistry);
    ControlPanel::setInstance($app);

    $bench = ['i2c' => new FakeI2CConnectionDriver, 'spi' => new FakeSPIConnectionDriver, 'app' => $app];
    $app->registerInstance('gpio.i2c', (new I2CConnectionManager($app))->extend('fake', fn () => $bench['i2c']));
    $app->registerInstance('gpio.spi', (new SPIConnectionManager($app))->extend('fake', fn () => $bench['spi']));

    $provider = new BMPServiceProvider($app);
    $provider->register();
    $provider->boot();

    return $bench;
}

/**
 * A booted sensor of the given class on a FakeBMPChip with its ID, set up by $setup. Its boot transactions are
 * forgotten, so a test counts only its own.
 *
 * @param  class-string<BMP>  $class
 * @return array{BMP, FakeBMPChip}
 */
function sensor(string $class = BMP280::class, ?Closure $setup = null, mixed ...$settings): array
{
    $chip = new FakeBMPChip($class::chip()->id());
    $setup?->__invoke($chip);
    $sensor = new $class(new BMPI2CTransport(new FakeBMPOnI2C($chip)), ...[...$settings, 'boot_now' => true]);
    $chip->transactions = [];

    return [$sensor, $chip];
}

pest()->afterEach(function (): void {
    ControlPanel::setInstance(null);
})->in(__DIR__);
