<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;

/** The BME280: temperature, pressure and humidity, chip ID 0x60. */
class BME280 extends BMP
{
    public static function chip(): BMPChip
    {
        return BMPChip::BME280;
    }
}
