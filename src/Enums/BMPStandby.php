<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;

/** CONFIG bits 7:5: the pause between two measurements in NORMAL mode. The chips differ in the last two. */
enum BMPStandby: int
{
    case MS_0_5 = 0b000;
    case MS_62_5 = 0b001;
    case MS_125 = 0b010;
    case MS_250 = 0b011;
    case MS_500 = 0b100;
    case MS_1000 = 0b101;

    /** 2000 ms on the BMP280, 10 ms on the BME280. */
    case MS_2000_OR_10 = 0b110;

    /** 4000 ms on the BMP280, 20 ms on the BME280. */
    case MS_4000_OR_20 = 0b111;

    public function milliseconds(BMPChip $chip): float
    {
        return match ($this) {
            self::MS_0_5 => 0.5,
            self::MS_62_5 => 62.5,
            self::MS_125 => 125.0,
            self::MS_250 => 250.0,
            self::MS_500 => 500.0,
            self::MS_1000 => 1000.0,
            self::MS_2000_OR_10 => $chip === BMPChip::BMP280 ? 2000.0 : 10.0,
            self::MS_4000_OR_20 => $chip === BMPChip::BMP280 ? 4000.0 : 20.0,
        };
    }

    /** @throws BMPException when the chip has no such standby time */
    public static function fromMilliseconds(float $milliseconds, BMPChip $chip): self
    {
        return array_find(self::cases(), fn (self $case): bool => $case->milliseconds($chip) === $milliseconds)
            ?? throw BMPException::noSuchSetting('standby', $milliseconds, implode(', ', array_map(fn (self $case): string => (string) $case->milliseconds($chip), self::cases())).' ms on this chip');
    }
}
