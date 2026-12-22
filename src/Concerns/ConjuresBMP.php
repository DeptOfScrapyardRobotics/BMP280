<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Concerns;

use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPConfig;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPControl;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPFilter;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPI2CAddress;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPMode;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPOversampling;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPSPIClock;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPStandby;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPI2CTransport;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPSPITransport;
use GeneralPurposeIO\Contracts\SPI\SPIMode;
use Voyager\Vessel\ControlPanel;

/**
 * The i2c() and spi() factories the circuit catalog calls. Their parameters are the keys of a
 * config/circuits/bmp280.php or bme280.php entry, so app('circuit')->conjure('bmp280') builds a booted sensor from the
 * app's config alone. A bus that is not connected yet is connected here; one the app already connected is shared.
 */
trait ConjuresBMP
{
    /**
     * @param  int  $temperature_oversampling  1, 2, 4, 8 or 16 samples
     * @param  int  $pressure_oversampling  the same, or 0 to skip pressure
     * @param  int  $filter  the IIR filter's coefficient: 0, 2, 4, 8 or 16
     * @param  bool  $continuous  measure over and over, $standby_ms apart, instead of once per measure()
     * @param  int|null  $humidity_oversampling  a BME280's: 0 to 16, once when null
     */
    public static function i2c(
        string $driver,
        string|int $device,
        int $slave = BMPI2CAddress::SDO_GROUNDED->value,
        int $temperature_oversampling = 2,
        int $pressure_oversampling = 16,
        int $filter = 0,
        bool $continuous = false,
        float $standby_ms = 0.5,
        ?int $humidity_oversampling = null,
        bool $boot_now = true,
    ): static {
        $settings = static::settings($temperature_oversampling, $pressure_oversampling, $filter, $continuous, $standby_ms, $humidity_oversampling);

        $bus = ControlPanel::getInstance()->make('gpio.i2c')->driver($driver);
        $i2c = $bus->device($device, $slave) ?? $bus->connectTo($device)->register()->device($device, $slave);

        if (is_null($i2c)) {
            throw BMPException::notConnected('I2C', $driver, $device);
        }

        return new static(new BMPI2CTransport($i2c), ...$settings, boot_now: $boot_now);
    }

    /**
     * Opens the bus in mode 0 when it is not connected yet, and clocks this chip select at $speed whatever the bus
     * runs at. The chips answer in modes 0 and 3, so a bus the app opened in either is shared.
     *
     * @param  int  $temperature_oversampling  1, 2, 4, 8 or 16 samples
     * @param  int  $pressure_oversampling  the same, or 0 to skip pressure
     * @param  int  $filter  the IIR filter's coefficient: 0, 2, 4, 8 or 16
     * @param  bool  $continuous  measure over and over, $standby_ms apart, instead of once per measure()
     * @param  int|null  $humidity_oversampling  a BME280's: 0 to 16, once when null
     */
    public static function spi(
        string $driver,
        string|int $device,
        int $chip_select = 0,
        int $speed = 1_000_000,
        int $temperature_oversampling = 2,
        int $pressure_oversampling = 16,
        int $filter = 0,
        bool $continuous = false,
        float $standby_ms = 0.5,
        ?int $humidity_oversampling = null,
        bool $boot_now = true,
    ): static {
        if ($speed < 1 || $speed > BMPSPIClock::MAX_HZ->value) {
            throw BMPException::spiClockOutOfRange($speed);
        }

        $settings = static::settings($temperature_oversampling, $pressure_oversampling, $filter, $continuous, $standby_ms, $humidity_oversampling);

        $bus = ControlPanel::getInstance()->make('gpio.spi')->driver($driver);
        $spi = $bus->device($device, $chip_select)
            ?? $bus->connectTo($device)->mode(SPIMode::MODE_0)->speed($speed)->register()->device($device, $chip_select);

        if (is_null($spi)) {
            throw BMPException::notConnected('SPI', $driver, $device);
        }

        $mode = $bus->settingsOf($device)?->mode;

        if (in_array($mode, [SPIMode::MODE_1, SPIMode::MODE_2], true)) {
            throw BMPException::wrongSpiMode($device, $mode->value);
        }

        $spi->speed($speed);

        return new static(new BMPSPITransport($spi), ...$settings, boot_now: $boot_now);
    }

    /** @return array{control: BMPControl, config: BMPConfig, humidity: BMPOversampling|null} */
    private static function settings(int $temperature, int $pressure, int $filter, bool $continuous, float $standby_ms, ?int $humidity): array
    {
        return [
            'control' => new BMPControl(
                BMPOversampling::fromSamples($temperature),
                BMPOversampling::fromSamples($pressure),
                $continuous ? BMPMode::NORMAL : BMPMode::SLEEP,
            ),
            'config' => new BMPConfig(BMPStandby::fromMilliseconds($standby_ms, static::chip()), BMPFilter::fromCoefficient($filter)),
            'humidity' => is_null($humidity) ? null : BMPOversampling::fromSamples($humidity),
        ];
    }
}
