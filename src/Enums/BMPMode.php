<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

/** CTRL_MEAS bits 1:0. */
enum BMPMode: int
{
    case SLEEP = 0b00;

    /** Measures once, then goes back to SLEEP. */
    case FORCED = 0b01;

    /** Measures over and over, waiting BMPConfig's standby time in between. */
    case NORMAL = 0b11;

    /** The chip takes 0b10 as FORCED too. */
    public static function fromBits(int $bits): self
    {
        return self::tryFrom($bits & 0b11) ?? self::FORCED;
    }
}
