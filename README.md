# bmp

[![Latest Version on Packagist](https://img.shields.io/packagist/v/dept-of-scrapyard-robotics/bmp.svg)](https://packagist.org/packages/dept-of-scrapyard-robotics/bmp)
[![License](https://img.shields.io/packagist/l/dept-of-scrapyard-robotics/bmp.svg)](LICENSE)

Read BMP280 and BME280 sensors from PHP over I2C or SPI, using the ScrapyardIO GPIO framework: pressure and temperature, and on the BME280 humidity.

Describe the wiring in a config file, ask the circuit catalog for the sensor, and call `measure()`. The two chips look alike and are often sold for one another; the ID is checked at boot, and the wrong one is named in the error.

## Requirements

- PHP 8.4, 8.5 or 8.6, thread-safe or not (8.4.27 or 8.5.12 at least, the framework's floor)
- A Venusian 0.12 application with the `scrapyard-io/framework` 0.12 components (`gpio/integrated-circuits`, and `gpio/i2c` or `gpio/spi`)
- An adapter for your hardware:
  - `microscrap/scrapyard-linux` (driver `native`) for a Raspberry Pi or other Linux board
  - `microscrap/scrapyard-ftdi` (driver `ftdi`) for FTDI boards such as the FT232H

## Installation

```bash
composer require dept-of-scrapyard-robotics/bmp
php computer vendor:publish --tag=bmp-config
```

The service provider is discovered automatically. It merges a wiring config for each chip under `circuits.bmp280` and `circuits.bme280`, and registers both with the circuit catalog. Publishing writes `config/circuits/bmp280.php` and `bme280.php`, each with an `i2c` and an `spi` entry and `driver => 'none'` until you fill in your bench.

## Quick start

A BMP280 on an FT232H's SPI, chip select on D4:

```php
// config/circuits/bmp280.php
return [
    'default_config' => 'spi',
    'configs' => [
        'spi' => [
            'driver' => 'ftdi',
            'device' => 'ft232h',
            'chip_select' => 0,
            'speed' => 1_000_000,
        ],
    ],
];
```

```php
$bmp = app('circuit')->conjure('bmp280');

$reading = $bmp->measure();
$reading->celsius;                 // 25.08
$reading->hectopascals();          // 1006.53
$reading->altitude(1013.25);       // metres, from the sea-level pressure of the day
$reading->relative_humidity;       // percent on a BME280, null on a BMP280
```

On an Adafruit FT232H, the I2C switch joins D1 and D2. SPI needs it off.

## Settings

| Key | Takes | Default |
|---|---|---|
| `slave` (I2C) | `0x76`, or `0x77` with SDO high | `0x76` |
| `chip_select`, `speed` (SPI) | the chip select; 1 Hz to 10 MHz | `0`, 1 MHz |
| `temperature_oversampling` | 1, 2, 4, 8, 16 | 2 |
| `pressure_oversampling` | 0 (not measured), 1, 2, 4, 8, 16 | 16 |
| `humidity_oversampling` (BME280) | 0 (not measured), 1, 2, 4, 8, 16 | 1 |
| `filter` | 0, 2, 4, 8, 16 | 0 |
| `continuous` | measure over and over instead of once per `measure()` | `false` |
| `standby_ms` | 0.5, 62.5, 125, 250, 500, 1000; then 2000, 4000 on the BMP280 and 10, 20 on the BME280 | 0.5 |

`configure()` changes them on a running sensor. SPI runs in mode 0 or 3; a bus already open in another mode is refused.

## In an event loop

`measure()` blocks for up to 43 ms at the BMP280's defaults. `trigger()` starts a measurement and returns; `collect()` returns the reading once it is done, and `null` until then.

```php
$bmp->trigger();

$loop->every(0.01, function () use ($bmp, $loop): void {
    if (! is_null($reading = $bmp->collect())) {
        $loop->forget('bmp280');
        // use $reading
    }
}, 'bmp280');
```

## Errors

Everything throws `BMPException`, which descends from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.

## Upgrading from 0.7

| 0.7 | 0.12 |
|---|---|
| `BMP280::i2c($device, $adapter)`, `BMP280::spi($device, $chip_select, $adapter)` | `conjure('bmp280')`, or `BMP280::i2c($driver, $device)`, `BMP280::spi($driver, $device, $chip_select)` |
| `temperature($unit)`, `pressure($unit)` | one `measure()`; `celsius`, `fahrenheit()`, `kelvin()`, `pascals`, `hectopascals()` |
| `$bmp->altitude`, `$bmp->sea_level_pressure` | `altitude($sea_level_hpa)`, `seaLevelPressure($altitude)` on the reading |
| `$bmp->iir_filter = ...`, `overscan_*`, `standby_period`, `mode` | `configure(BMPControl, BMPConfig)` |
| `...\BMP\BMP280\BMP280` | `...\BMP\BMP280` |

## Testing

```bash
composer install
vendor/bin/pest
```

The suite runs against a register model of the chips, with the BMP280 data sheet's worked example for its numbers, so it needs no hardware.

## Security

See [SECURITY.md](SECURITY.md) for the support policy and how to report a vulnerability.

## License

MIT. See [LICENSE](LICENSE).
