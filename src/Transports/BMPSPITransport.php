<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Transports;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPRegister;
use GeneralPurposeIO\Contracts\SPI\SPITransport;

/** 4-wire SPI in mode 0 or 3: bit 7 of the register byte is set for a read and clear for a write. */
class BMPSPITransport extends BMPTransport
{
    public function __construct(SPITransport $bus)
    {
        parent::__construct($bus);
    }

    protected function addressing(BMPRegister $register, bool $read): string
    {
        return chr($read ? $register->value | 0x80 : $register->value & 0x7F);
    }
}
