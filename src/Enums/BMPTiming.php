<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Enums;

/** Waits the driver makes, beyond the measurement time its oversampling sets. */
enum BMPTiming
{
    /** After a reset, before the next conversation: the data sheets' start-up time. */
    case START_UP;

    /** Between two status reads while the chip is busy. */
    case POLL;

    /** How long the chip may take to copy its trimming values after a reset. */
    case START_UP_LIMIT;

    public function microseconds(): int
    {
        return match ($this) {
            self::START_UP, self::POLL => 2_000,
            self::START_UP_LIMIT => 50_000,
        };
    }
}
