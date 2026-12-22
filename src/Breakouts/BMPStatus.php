<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Breakouts;

use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** STATUS, 0xF3, read only. Bit 3 a measurement is running; 0 the trimming values are being copied after a reset. */
readonly class BMPStatus extends DataRegister
{
    public function __construct(
        public bool $measuring = false,
        public bool $copying = false,
    ) {}

    public function toBits(): string
    {
        return sprintf('0000%b00%b', $this->measuring, $this->copying);
    }

    public static function fromByte(int $byte): static
    {
        return new static(measuring: ($byte >> 3 & 1) === 1, copying: ($byte & 1) === 1);
    }

    public static function none(): static
    {
        return new static;
    }
}
