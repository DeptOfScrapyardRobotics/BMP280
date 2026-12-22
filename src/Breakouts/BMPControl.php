<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Breakouts;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPMode;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPOversampling;
use GeneralPurposeIO\IntegratedCircuits\DataRegister;

/** CTRL_MEAS, 0xF4. Bits 7:5 temperature oversampling, 4:2 pressure oversampling, 1:0 mode. Power-on: 0x00. */
readonly class BMPControl extends DataRegister
{
    public function __construct(
        public BMPOversampling $temperature = BMPOversampling::X2,
        public BMPOversampling $pressure = BMPOversampling::X16,
        public BMPMode $mode = BMPMode::SLEEP,
    ) {}

    /** The same oversampling in another mode. */
    public function in(BMPMode $mode): static
    {
        return new static($this->temperature, $this->pressure, $mode);
    }

    public function toBits(): string
    {
        return sprintf('%03b%03b%02b', $this->temperature->value, $this->pressure->value, $this->mode->value);
    }

    public static function fromByte(int $byte): static
    {
        return new static(
            BMPOversampling::fromBits($byte >> 5),
            BMPOversampling::fromBits($byte >> 2),
            BMPMode::fromBits($byte),
        );
    }

    public static function none(): static
    {
        return new static(BMPOversampling::SKIPPED, BMPOversampling::SKIPPED);
    }
}
