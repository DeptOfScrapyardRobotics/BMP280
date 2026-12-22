<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;

/** CONFIG bits 4:2: the IIR filter over pressure and temperature, which damps a slammed door or a gust. */
enum BMPFilter: int
{
    case OFF = 0b000;
    case X2 = 0b001;
    case X4 = 0b010;
    case X8 = 0b011;
    case X16 = 0b100;

    public function coefficient(): int
    {
        return $this === self::OFF ? 0 : 1 << $this->value;
    }

    /** The bit patterns above 100 are a coefficient of 16 too. */
    public static function fromBits(int $bits): self
    {
        return self::tryFrom($bits & 0b111) ?? self::X16;
    }

    /** @throws BMPException when the chips have no such filter */
    public static function fromCoefficient(int $coefficient): self
    {
        return array_find(self::cases(), fn (self $case): bool => $case->coefficient() === $coefficient)
            ?? throw BMPException::noSuchSetting('filter', $coefficient, 'a coefficient of 0, 2, 4, 8 or 16');
    }
}
