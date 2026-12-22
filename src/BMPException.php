<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;
use GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException;
use Throwable;

class BMPException extends CircuitException
{
    public static function invalidChipId(int $read, BMPChip $expected): static
    {
        $found = BMPChip::fromId($read);

        return new static(sprintf('%s ID reads 0x%02X where the chip has 0x%02X. ', $expected->name, $read, $expected->id()).(is_null($found)
            ? 'Check the wiring, the address or chip select, and what else is on the bus.'
            : "This is a {$found->name}: conjure('{$found->value}')."));
    }

    public static function notConnected(string $protocol, string $driver, string|int $device): static
    {
        return new static("BMP could not get a {$protocol} connection from driver [{$driver}] on device [{$device}].");
    }

    public static function refused(string $what): static
    {
        return new static("BMP {$what}: the bus did not take it. Check the sensor's power, wiring and address.");
    }

    public static function busCannotSend(string $bus, Throwable $previous): static
    {
        return new static("BMP cannot talk on its bus [{$bus}]: {$previous->getMessage()}", previous: $previous);
    }

    public static function blankCalibration(): static
    {
        return new static('BMP trimming values read blank, so no measurement can be worked out. Check the wiring and power.');
    }

    public static function stillBusy(string $what, int $microseconds): static
    {
        return new static(sprintf('BMP %s: the chip was still busy after %d ms.', $what, intdiv($microseconds, 1000)));
    }

    public static function noSuchSetting(string $setting, int|float $value, string $takes): static
    {
        return new static("BMP {$setting} takes {$takes}; got {$value}.");
    }

    public static function temperatureNeeded(): static
    {
        return new static('BMP temperature cannot be skipped: pressure and humidity are worked out from it.');
    }

    public static function restsInForced(): static
    {
        return new static('BMP rests in SLEEP or NORMAL mode; FORCED is one measurement, which trigger() starts.');
    }

    public static function threeWire(): static
    {
        return new static('BMP is driven over 4-wire SPI or I2C; three-wire SPI would cut the driver off from the chip.');
    }

    public static function noHumidity(BMPChip $chip): static
    {
        return new static("{$chip->name} does not measure humidity; a BME280 does.");
    }

    public static function notMeasured(string $quantity): static
    {
        return new static("BMP did not measure {$quantity}: its oversampling is 0, or the chip has none.");
    }

    public static function spiClockOutOfRange(int $hz): static
    {
        return new static("BMP SPI runs at 1 Hz to 10 MHz; got {$hz} Hz.");
    }

    public static function wrongSpiMode(string|int $device, int $mode): static
    {
        return new static("BMP needs SPI mode 0 or 3, but bus {$device} was opened in mode {$mode}.");
    }
}
