<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Transports;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPRegister;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;

/** I2C: the register address as it is; a read follows it with a repeated START. */
class BMPI2CTransport extends BMPTransport
{
    public function __construct(I2CTransport $bus)
    {
        parent::__construct($bus);
    }

    protected function addressing(BMPRegister $register, bool $read): string
    {
        return chr($register->value);
    }
}
