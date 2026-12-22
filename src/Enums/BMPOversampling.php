<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;

/** How many samples one measurement averages: less noise for more time. */
enum BMPOversampling: int
{
    /** Not measured at all. */
    case SKIPPED = 0b000;
    case X1 = 0b001;
    case X2 = 0b010;
    case X4 = 0b011;
    case X8 = 0b100;
    case X16 = 0b101;

    public function samples(): int
    {
        return $this === self::SKIPPED ? 0 : 1 << ($this->value - 1);
    }

    /** The bit patterns 110 and 111 are 16 samples too. */
    public static function fromBits(int $bits): self
    {
        return self::tryFrom($bits & 0b111) ?? self::X16;
    }

    /** @throws BMPException when the chips have no such oversampling */
    public static function fromSamples(int $samples): self
    {
        return array_find(self::cases(), fn (self $case): bool => $case->samples() === $samples)
            ?? throw BMPException::noSuchSetting('oversampling', $samples, '0, 1, 2, 4, 8 or 16 samples');
    }
}
