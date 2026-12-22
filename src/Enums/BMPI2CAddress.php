<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

/** Which address the chip answers at, by its SDO pin. */
enum BMPI2CAddress: int
{
    case SDO_GROUNDED = 0x76;
    case SDO_ENERGIZED = 0x77;
}
