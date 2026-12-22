<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

use DeptOfScrapyardRobotics\Sensors\BMP\BME280;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP;
use DeptOfScrapyardRobotics\Sensors\BMP\BMP280;

/** The two chips, by their circuit catalog slug. The BME280 is a BMP280 that also measures humidity. */
enum BMPChip: string
{
    case BMP280 = 'bmp280';
    case BME280 = 'bme280';

    /** @return class-string<BMP> */
    public function class(): string
    {
        return match ($this) {
            self::BMP280 => BMP280::class,
            self::BME280 => BME280::class,
        };
    }

    /** What the chip's ID register reads. */
    public function id(): int
    {
        return match ($this) {
            self::BMP280 => 0x58,
            self::BME280 => 0x60,
        };
    }

    public static function fromId(int $id): ?self
    {
        return array_find(self::cases(), fn (self $chip): bool => $chip->id() === $id);
    }

    public function measuresHumidity(): bool
    {
        return $this === self::BME280;
    }

    /** The bytes of one measurement: pressure and temperature, three each, and two of humidity where there is any. */
    public function dataLength(): int
    {
        return $this->measuresHumidity() ? 8 : 6;
    }
}
