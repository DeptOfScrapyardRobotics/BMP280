<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

/** The register map, by address. HUMIDITY_1, HUMIDITY_2 and CTRL_HUM are the BME280's alone. */
enum BMPRegister: int
{
    /** The temperature and pressure trimming values, 24 bytes. */
    case CALIBRATION = 0x88;

    /** The first humidity trimming value, one byte. */
    case HUMIDITY_1 = 0xA1;

    case ID = 0xD0;

    /** Takes BMPReset::POWER_ON. */
    case RESET = 0xE0;

    /** The other humidity trimming values, seven bytes. */
    case HUMIDITY_2 = 0xE1;

    /** Humidity oversampling, in bits 2:0. The chip takes it on at the next write to CTRL_MEAS. */
    case CTRL_HUM = 0xF2;

    /** BMPStatus. */
    case STATUS = 0xF3;

    /** BMPControl. */
    case CTRL_MEAS = 0xF4;

    /** BMPConfig. */
    case CONFIG = 0xF5;

    /** Pressure, temperature, then humidity, high byte first. */
    case DATA = 0xF7;
}
