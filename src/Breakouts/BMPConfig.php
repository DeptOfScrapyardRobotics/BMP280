<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Breakouts;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPFilter;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPStandby;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/**
 * CONFIG, 0xF5. Bits 7:5 standby, 4:2 filter, 0 three-wire SPI; bit 1 is reserved. Power-on: 0x00. The chip may
 * ignore a write to it outside SLEEP, so the driver writes it there.
 */
readonly class BMPConfig extends DataRegister
{
    public function __construct(
        public BMPStandby $standby = BMPStandby::MS_0_5,
        public BMPFilter $filter = BMPFilter::OFF,
        public bool $three_wire = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('%03b%03b0%b', $this->standby->value, $this->filter->value, $this->three_wire);
    }

    public static function fromByte(int $byte): static
    {
        return new static(BMPStandby::from($byte >> 5 & 0b111), BMPFilter::fromBits($byte >> 2), ($byte & 1) === 1);
    }

    public static function none(): static
    {
        return new static;
    }
}
