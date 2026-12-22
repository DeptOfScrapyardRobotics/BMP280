<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;

/** The BMP280: temperature and pressure, chip ID 0x58. */
class BMP280 extends BMP
{
    public static function chip(): BMPChip
    {
        return BMPChip::BMP280;
    }
}
