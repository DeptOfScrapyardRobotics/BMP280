<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

/** SPI clock limits from the data sheets, in Hz. */
enum BMPSPIClock: int
{
    /** The fastest clock the chips take. */
    case MAX_HZ = 10_000_000;
}
