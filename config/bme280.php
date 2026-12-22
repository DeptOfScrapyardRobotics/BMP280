<?php

use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPI2CAddress;

/*
| How the sensor is wired. Each config names its protocol and holds the i2c() or spi() factory's parameters.
| Oversampling is samples per measurement: 1, 2, 4, 8 or 16; pressure and humidity also 0, not measured. filter is the
| IIR filter's coefficient: 0, 2, 4, 8 or 16. continuous measures over and over, standby_ms apart: 0.5, 62.5, 125,
| 250, 500, 1000, 10 or 20.
*/

$sensing = [
    'temperature_oversampling' => 2,
    'pressure_oversampling' => 16,
    'filter' => 0,
    'continuous' => false,
    'standby_ms' => 0.5,
    'humidity_oversampling' => 1,
];

return [
    'default_config' => 'i2c',
    'configs' => [
        'i2c' => [
            'driver' => 'none',
            'device' => '',
            'slave' => BMPI2CAddress::SDO_GROUNDED->value,
            ...$sensing,
        ],
        'spi' => [
            'driver' => 'none',
            'device' => '',
            'chip_select' => 0,
            'speed' => 1_000_000,
            ...$sensing,
        ],
    ],
];
