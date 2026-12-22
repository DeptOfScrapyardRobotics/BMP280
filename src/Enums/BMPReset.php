<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

enum BMPReset: int
{
    /** Written to RESET, restarts the chip as a power cycle does. Any other value does nothing. */
    case POWER_ON = 0xB6;
}
