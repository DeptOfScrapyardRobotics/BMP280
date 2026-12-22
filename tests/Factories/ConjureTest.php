<?php

use DeptOfScrapyardRobotics\Sensors\BMP\BME280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPI2CAddress;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPChip;
use GeneralPurposeIO\Contracts\SPI\SPIMode;

/** @return array<string, mixed> a config whose default entry is SPI on the fake driver */
function onSPI(array $wiring = []): array
{
    return ['default_config' => 'spi', 'configs' => ['spi' => ['driver' => 'fake', 'device' => 0, ...$wiring]]];
}

it('conjures a booted BMP280 on SPI in mode 0, its chip select at its own clock', function (): void {
    $bench = conjureBench(['bmp280' => onSPI(['chip_select' => 2, 'speed' => 4_000_000])]);

    $bmp = $bench['app']->make('circuit')->conjure('bmp280');

    expect($bmp)->toBeInstanceOf(BMP280::class)
        ->and($bmp->hasBooted())->toBeTrue()
        ->and($bench['spi']->settingsOf(0)->mode)->toBe(SPIMode::MODE_0)
        ->and($bench['spi']->selects['0:2']->clock())->toBe(4_000_000)
        ->and($bmp->measure()->celsius)->toEqualWithDelta(25.08, 0.005);
});

it('conjures a BME280 on I2C with every setting the config gives', function (): void {
    $bench = conjureBench(['bme280' => ['configs' => ['i2c' => [
        'driver' => 'fake', 'device' => 1, 'slave' => BMPI2CAddress::SDO_ENERGIZED->value, 'temperature_oversampling' => 1, 'pressure_oversampling' => 4,
        'filter' => 8, 'continuous' => true, 'standby_ms' => 20, 'humidity_oversampling' => 16,
    ]]]]);
    $chip = $bench['i2c']->chips['1:119'] = new FakeBMPChip(0x60);

    expect($bench['app']->make('circuit')->conjure('bme280'))->toBeInstanceOf(BME280::class)
        ->and([$chip->registers[0xF2], $chip->registers[0xF4], $chip->registers[0xF5]])->toBe([0x05, 0x2F, 0xEC]);
});

it('shares a bus the app opened in mode 0 or 3, and refuses the modes the chips do not answer in', function (int $mode, bool $works): void {
    $bench = conjureBench(['bmp280' => onSPI()]);
    $bench['app']->make('gpio.spi')->driver('fake')->connectTo(0)->mode(SPIMode::from($mode))->register();
    $conjure = fn () => $bench['app']->make('circuit')->conjure('bmp280');

    $works ? expect($conjure())->toBeInstanceOf(BMP280::class) : expect($conjure)->toThrow(BMPException::class, "opened in mode {$mode}");
    expect($bench['spi']->opened)->toBe([0]);
})->with([[0, true], [1, false], [2, false], [3, true]]);

it('takes the slowest and the fastest SPI clock the chips do', function (int $hz): void {
    $bench = conjureBench(['bmp280' => onSPI(['speed' => $hz])]);
    $bench['app']->make('circuit')->conjure('bmp280');

    expect($bench['spi']->selects['0:0']->clock())->toBe($hz);
})->with([1, 10_000_000]);

it('refuses settings the chip does not have before a bus is opened', function (array $wiring, string $refusal): void {
    $bench = conjureBench(['bmp280' => onSPI($wiring)]);

    expect(fn () => $bench['app']->make('circuit')->conjure('bmp280'))->toThrow(BMPException::class, $refusal)
        ->and($bench['spi']->opened)->toBe([]);
})->with([
    [['speed' => 10_000_001], 'got 10000001 Hz'],
    [['speed' => 0], 'got 0 Hz'],
    [['pressure_oversampling' => 3], 'got 3'],
    [['filter' => 5], 'got 5'],
    [['standby_ms' => 20], 'got 20'],
]);

it('leaves a conjured sensor unbooted when the config says so', function (): void {
    $bench = conjureBench(['bmp280' => onSPI(['boot_now' => false])]);

    expect($bench['app']->make('circuit')->conjure('bmp280')->hasBooted())->toBeFalse()
        ->and($bench['spi']->chips['0:0']->transactions)->toBe([]);
});
