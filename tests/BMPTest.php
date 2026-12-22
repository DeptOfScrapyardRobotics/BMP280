<?php

use DeptOfScrapyardRobotics\Sensors\BMP\BME280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPConfig;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPControl;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPFilter;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPMode;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPOversampling;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPStandby;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPChip;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPOnI2C;
use DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support\FakeBMPOnSPI;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPI2CTransport;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPSPITransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;

it('boots: the ID, a reset, the settings from sleep, then the trimming values', function (string $class, int $id, array $settings, array $trimming): void {
    $chip = new FakeBMPChip($id);
    $sensor = new $class(new BMPI2CTransport(new FakeBMPOnI2C($chip)), boot_now: true);

    expect($sensor)->toBeInstanceOf(Sensor::class)
        ->and($sensor->hasBooted())->toBeTrue()
        ->and($chip->transactions)->toBe([['r D0 1'], ['w E0 B6'], ['r F3 1'], ['r F3 1'], $settings, $trimming]);
})->with([
    'BMP280' => [BMP280::class, 0x58, ['w F4 54', 'w F5 00', 'w F4 54'], ['r 88 24']],
    'BME280' => [BME280::class, 0x60, ['w F4 54', 'w F5 00', 'w F2 01', 'w F4 54'], ['r 88 24', 'r A1 1', 'r E1 7']],
]);

it('refuses the other chip by name, and something else or nothing by its wiring', function (Closure $boot, string $refusal): void {
    expect($boot)->toThrow(BMPException::class, $refusal);
})->with([
    'a BME280 as a BMP280' => [fn () => new BMP280(new BMPI2CTransport(new FakeBMPOnI2C(new FakeBMPChip(0x60))), boot_now: true), "This is a BME280: conjure('bme280')"],
    'a BMP280 as a BME280' => [fn () => new BME280(new BMPI2CTransport(new FakeBMPOnI2C(new FakeBMPChip(0x58))), boot_now: true), "This is a BMP280: conjure('bmp280')"],
    'nothing on I2C' => [fn () => sensor(BMP280::class, fn (FakeBMPChip $chip) => $chip->present = false), 'read of ID: the bus did not take it'],
    'nothing on SPI' => [function (): void {
        $chip = new FakeBMPChip;
        $chip->present = false;
        new BMP280(new BMPSPITransport(new FakeBMPOnSPI($chip)), boot_now: true);
    }, 'ID reads 0xFF where the chip has 0x58. Check the wiring'],
]);

it('refuses blank trimming values', function (string $byte): void {
    sensor(BMP280::class, fn (FakeBMPChip $chip) => $chip->load(0x88, str_repeat($byte, 24)));
})->with(["\x00", "\xFF"])->throws(BMPException::class, 'trimming values read blank');

it('gives up on a reset that never finishes', function (): void {
    sensor(BMP280::class, fn (FakeBMPChip $chip) => $chip->copying = PHP_INT_MAX);
})->throws(BMPException::class, 'reset: the chip was still busy after 50 ms');

it('measures the data sheet\'s worked example: one trigger, then state and data together until the chip sleeps', function (): void {
    [$bmp, $chip] = sensor();

    $reading = $bmp->measure();

    expect($chip->transactions)->toBe([['w F4 55'], ['r F3 2', 'r F7 6'], ['r F3 2', 'r F7 6']])
        ->and($reading->celsius)->toEqualWithDelta(25.08, 0.005)
        ->and($reading->pascals)->toEqualWithDelta(100_653.27, 0.05)
        ->and($reading->relative_humidity)->toBeNull();
});

it('measures humidity with a BME280', function (): void {
    [$bme, $chip] = sensor(BME280::class);

    $reading = $bme->measure();

    expect(end($chip->transactions))->toBe(['r F3 2', 'r F7 8'])
        ->and($reading->pascals)->toEqualWithDelta(100_653.27, 0.05)
        ->and($reading->relative_humidity)->toBeGreaterThan(30.0)->toBeLessThan(60.0);
});

it('takes every bit of the raw counts, and each humidity trimming value from its own register', function (): void {
    [$bme] = sensor(BME280::class, function (FakeBMPChip $chip): void {
        [$chip->temperature, $chip->pressure, $chip->humidity] = [534_399, 370_287, 28_159];
    });
    $calibration = $bme->calibration();
    $fine = $calibration->fine(534_399);

    $reading = $bme->measure();

    expect($calibration->humidity)->toBe(['H1' => 75, 'H2' => 362, 'H3' => 0, 'H4' => 324, 'H5' => 50, 'H6' => 30])
        ->and($reading->celsius)->toBe($calibration->celsius($fine))
        ->and($reading->pascals)->toBe($calibration->pascals(370_287, $fine))
        ->and($reading->relative_humidity)->toBe($calibration->relativeHumidity(28_159, $fine));
});

it('splits a measurement: trigger, then null until it is done, and never an old one meanwhile', function (): void {
    [$bmp, $chip] = sensor(setup: fn (FakeBMPChip $chip) => $chip->reads_per_measurement = 3);
    $bmp->measure();
    $chip->temperature = 530_000;

    $bmp->trigger();

    expect([$bmp->collect(), $bmp->collect()])->toBe([null, null])
        ->and($bmp->collect()->celsius)->toBeGreaterThan(28.0);
});

it('does not take an old measurement for the new one while STATUS is late to show it started', function (): void {
    [$bmp, $chip] = sensor(setup: function (FakeBMPChip $chip): void {
        $chip->reads_per_measurement = 3;
        $chip->unseen_reads = 2;
    });
    $bmp->measure();
    $chip->temperature = 530_000;

    $bmp->trigger();

    expect([$bmp->collect(), $bmp->collect()])->toBe([null, null])
        ->and($bmp->collect()->celsius)->toBeGreaterThan(28.0);
});

it('collects nothing from a chip that has never measured', function (): void {
    expect(sensor()[0]->collect())->toBeNull();
});

it('gives up on a measurement that never ends', function (): void {
    [$bmp] = sensor(BMP280::class, fn (FakeBMPChip $chip) => $chip->reads_per_measurement = PHP_INT_MAX, new BMPControl(BMPOversampling::X1, BMPOversampling::X1));

    $bmp->measure();
})->throws(BMPException::class, 'measurement: the chip was still busy');

it('reads the latest in normal mode without a trigger, waiting only for the first', function (): void {
    [$bmp, $chip] = sensor(BMP280::class, null, new BMPControl(mode: BMPMode::NORMAL));

    $bmp->measure();
    $first = count($chip->transactions);
    $bmp->trigger();
    $bmp->measure();

    expect($chip->registers[0xF4])->toBe(0x57)
        ->and($first)->toBe(2)
        ->and($chip->transactions)->toHaveCount(3)
        ->each->toBe(['r F3 2', 'r F7 6']);
});

it('skips what is not oversampled', function (): void {
    [$bme] = sensor(BME280::class, null, new BMPControl(pressure: BMPOversampling::SKIPPED), humidity: BMPOversampling::SKIPPED);

    $reading = $bme->measure();

    expect($reading->celsius)->toEqualWithDelta(25.08, 0.005)
        ->and([$reading->pascals, $reading->relative_humidity])->toBe([null, null]);
});

it('configures in one transaction by way of sleep, so CONFIG is taken in normal mode too', function (): void {
    [$bme, $chip] = sensor(BME280::class, null, new BMPControl(mode: BMPMode::NORMAL));

    $bme->configure(config: new BMPConfig(BMPStandby::MS_125, BMPFilter::X16), humidity: BMPOversampling::X4);

    expect($chip->transactions)->toBe([['w F4 54', 'w F5 50', 'w F2 03', 'w F4 57']])
        ->and($chip->registers[0xF5])->toBe(0x50)
        ->and($bme->config()->filter)->toBe(BMPFilter::X16)
        ->and($bme->control()->mode)->toBe(BMPMode::NORMAL)
        ->and($bme->humidityOversampling())->toBe(BMPOversampling::X4);
});

it('puts the settings back after a reset', function (): void {
    [$bmp, $chip] = sensor(BMP280::class, null, new BMPControl(BMPOversampling::X1, BMPOversampling::X4), new BMPConfig(filter: BMPFilter::X4));

    $bmp->reset();

    expect([$chip->registers[0xF4], $chip->registers[0xF5]])->toBe([0x2C, 0x08]);
});

it('refuses settings the chip or the driver cannot work with, and keeps the old ones', function (Closure $change, string $refusal): void {
    [$bmp, $chip] = sensor();

    expect(fn () => $change($bmp))->toThrow(BMPException::class, $refusal)
        ->and($chip->transactions)->toBe([])
        ->and($bmp->control()->toByte())->toBe(0x54);
})->with([
    [fn (BMP280 $bmp) => $bmp->configure(new BMPControl(BMPOversampling::SKIPPED)), 'temperature cannot be skipped'],
    [fn (BMP280 $bmp) => $bmp->configure(new BMPControl(mode: BMPMode::FORCED)), 'rests in SLEEP or NORMAL'],
    [fn (BMP280 $bmp) => $bmp->configure(config: new BMPConfig(three_wire: true)), 'three-wire SPI'],
    [fn (BMP280 $bmp) => $bmp->configure(humidity: BMPOversampling::X1), 'BMP280 does not measure humidity'],
]);

it('refuses those settings when it is made too, and does not boot unless told to', function (): void {
    $chip = new FakeBMPChip;
    $transport = new BMPI2CTransport(new FakeBMPOnI2C($chip));

    expect(fn () => new BMP280($transport, new BMPControl(BMPOversampling::SKIPPED)))->toThrow(BMPException::class, 'temperature cannot be skipped')
        ->and((new BMP280($transport))->hasBooted())->toBeFalse()
        ->and($chip->transactions)->toBe([]);
});

it('knows the longest a measurement takes, as the data sheets tabulate it', function (string $class, BMPControl $control, int $microseconds): void {
    expect(sensor($class, null, $control)[0]->measurementMicroseconds())->toBe($microseconds);
})->with([
    'BMP280 ultra low power, 6.4 ms' => [BMP280::class, new BMPControl(BMPOversampling::X1, BMPOversampling::X1), 6_425],
    'BMP280 ultra high resolution, 43.2 ms' => [BMP280::class, new BMPControl, 43_225],
    'BME280 all once, 9.3 ms' => [BME280::class, new BMPControl(BMPOversampling::X1, BMPOversampling::X1), 9_300],
]);

it('sets bit 7 of the register for an SPI read, and clears it for each byte written', function (): void {
    $bus = new FakeBMPOnSPI(new FakeBMPChip);
    $bmp = new BMP280(new BMPSPITransport($bus), boot_now: true);

    expect($bus->sent)->toBe(['d0', '60b6', 'f3', 'f3', '745475007454', '88'])
        ->and($bmp->measure()->pascals)->toEqualWithDelta(100_653.27, 0.05);
});

it('names what the bus refused', function (): void {
    [$bmp, $chip] = sensor();
    $chip->present = false;

    expect($bmp->trigger(...))->toThrow(BMPException::class, 'write of CTRL_MEAS')
        ->and($bmp->collect(...))->toThrow(BMPException::class, 'read of STATUS, DATA');
});
