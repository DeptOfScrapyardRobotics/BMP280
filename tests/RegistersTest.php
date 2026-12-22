<?php

use DeptOfScrapyardRobotics\Sensors\BMP\BMPCalibration;
use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;
use DeptOfScrapyardRobotics\Sensors\BMP\BMPReading;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPConfig;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPControl;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPStatus;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPFilter;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPOversampling;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPStandby;

it('gives every byte back, less its reserved bits and with spare patterns as what the chip takes them for', function (): void {
    foreach (range(0, 255) as $byte) {
        $mode = ($byte & 0b11) === 0b10 ? 0b01 : $byte & 0b11;

        expect(BMPStatus::fromByte($byte)->toByte())->toBe($byte & 0b1001)
            ->and(BMPControl::fromByte($byte)->toByte())->toBe(min($byte >> 5, 5) << 5 | min($byte >> 2 & 7, 5) << 2 | $mode)
            ->and(BMPConfig::fromByte($byte)->toByte())->toBe($byte & 0xE0 | min($byte >> 2 & 7, 4) << 2 | $byte & 1);
    }
});

it('has none() at each register\'s power-on value', function (): void {
    expect([BMPStatus::none()->toByte(), BMPControl::none()->toByte(), BMPConfig::none()->toByte()])->toBe([0, 0, 0]);
});

it('takes settings in samples, coefficients and milliseconds, and refuses the rest', function (): void {
    expect(array_map(fn (int $n) => BMPOversampling::fromSamples($n)->value, [0, 1, 2, 4, 8, 16]))->toBe([0, 1, 2, 3, 4, 5])
        ->and(array_map(fn (int $n) => BMPFilter::fromCoefficient($n)->value, [0, 2, 4, 8, 16]))->toBe([0, 1, 2, 3, 4])
        ->and(fn () => BMPOversampling::fromSamples(3))->toThrow(BMPException::class, 'got 3')
        ->and(fn () => BMPFilter::fromCoefficient(1))->toThrow(BMPException::class, 'got 1');
});

it('takes each chip\'s standby times, which differ in the last two', function (BMPChip $chip, array $milliseconds, float $refused): void {
    foreach ($milliseconds as $code => $time) {
        expect(BMPStandby::fromMilliseconds($time, $chip)->value)->toBe($code);
    }

    expect(fn () => BMPStandby::fromMilliseconds($refused, $chip))->toThrow(BMPException::class, "ms on this chip; got {$refused}");
})->with([
    [BMPChip::BMP280, [0.5, 62.5, 125, 250, 500, 1000, 2000, 4000], 20],
    [BMPChip::BME280, [0.5, 62.5, 125, 250, 500, 1000, 10, 20], 2000],
]);

it('unpacks each trimming value from its place, signed but for T1, P1, H1 and H3, two of them sharing a byte', function (): void {
    $words = [65_534, -2, -3, 65_533, -5, -6, -7, -8, -9, -10, -11, -12];
    $calibration = BMPCalibration::fromBytes(pack('v12', ...array_map(fn (int $word): int => $word & 0xFFFF, $words)), "\xFE\x9C\xFF\xC8\xEC\xBF\xFC\xF6");

    expect(array_values($calibration->temperature))->toBe(array_slice($words, 0, 3))
        ->and(array_values($calibration->pressure))->toBe(array_slice($words, 3))
        ->and($calibration->humidity)->toBe(['H1' => 254, 'H2' => -100, 'H3' => 200, 'H4' => -305, 'H5' => -53, 'H6' => -10]);
});

/*
| Expected values are from the data sheets' other formulas, the integer ones, computed apart from this package.
*/
it('works out what the bench\'s BMP280 sent as the integer formulas do', function (): void {
    $calibration = BMPCalibration::fromBytes(hex2bin('c26e006918fc1e8ef2d6d00bc1144b00f9ff8c3cf8c67017'));
    $fine = $calibration->fine(534_392);

    expect($calibration->celsius($fine))->toEqualWithDelta(25.794, 0.001)
        ->and($calibration->pascals(370_273, $fine))->toEqualWithDelta(101_990.08, 0.1);
});

it('agrees with the integer formulas cold, warm and hot, with trimming values that make every term count', function (int $raw, float $celsius, array $pascals, array $percent): void {
    $calibration = new BMPCalibration(
        ['T1' => 27504, 'T2' => 26435, 'T3' => -1000],
        ['P1' => 36477, 'P2' => -10685, 'P3' => 30240, 'P4' => 2855, 'P5' => 1400, 'P6' => -700, 'P7' => 15500, 'P8' => -14600, 'P9' => 6000],
        ['H1' => 75, 'H2' => 362, 'H3' => 100, 'H4' => 324, 'H5' => 50, 'H6' => 100],
    );
    $fine = $calibration->fine($raw);

    expect($calibration->celsius($fine))->toEqualWithDelta($celsius, 0.001);

    foreach ($pascals as $counts => $expected) {
        expect($calibration->pascals($counts, $fine))->toEqualWithDelta($expected, 0.5);
    }

    foreach ($percent as $counts => $expected) {
        expect($calibration->relativeHumidity($counts, $fine))->toEqualWithDelta($expected, 0.02);
    }
})->with([
    'cold' => [400_000, -12.644, [415_148 => 96_692.7, 300_000 => 114_939.4], [26_000 => 26.129, 30_000 => 44.360]],
    'warm' => [519_888, 25.082, [415_148 => 100_647.6, 300_000 => 120_592.3], [26_000 => 30.407, 30_000 => 54.041]],
    'hot' => [640_000, 62.551, [415_148 => 102_867.4, 300_000 => 123_417.7], [26_000 => 37.128, 30_000 => 69.637]],
]);

it('holds humidity to 0 to 100', function (): void {
    $calibration = BMPCalibration::fromBytes(pack('v12', 27504, 26435, 64536, 36477, 0, 0, 0, 0, 0, 0, 0, 0), "\x4B\x6A\x01\x00\x14\x24\x03\x1E");

    expect([$calibration->relativeHumidity(0, 128_422.0), $calibration->relativeHumidity(65_535, 128_422.0)])->toBe([0.0, 100.0]);
});

it('converts a reading, and refuses what was not measured', function (): void {
    $reading = new BMPReading(25.0, 100_000.0, 50.0);
    $bare = new BMPReading(25.0);

    expect($reading->fahrenheit())->toBe(77.0)
        ->and($reading->kelvin())->toBe(298.15)
        ->and($reading->hectopascals())->toBe(1000.0)
        ->and($reading->altitude())->toEqualWithDelta(110.9, 0.2)
        ->and($reading->altitude(1000.0))->toBe(0.0)
        ->and($reading->altitude($reading->seaLevelPressure(300.0)))->toEqualWithDelta(300.0, 1e-6)
        ->and($reading->dewPoint())->toEqualWithDelta(13.85, 0.05)
        ->and($bare->altitude(...))->toThrow(BMPException::class, 'did not measure pressure')
        ->and($bare->dewPoint(...))->toThrow(BMPException::class, 'did not measure humidity');
});
