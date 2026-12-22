<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support;

use GeneralPurposeIO\SPI\SPIConnectionDriver;
use GeneralPurposeIO\SPI\SPIConnectionFactory;

/** Hands out the chip on each chip select, keyed device:chip select, and keeps each bus transport. */
final class FakeSPIConnectionDriver extends SPIConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeBMPChip> */
    public array $chips = [];

    /** @var array<string, FakeBMPOnSPI> */
    public array $selects = [];

    protected function newConnection(int|string $device): SPIConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeSPIConnectionFactory($device, $this);
    }

    protected function getTransport(int|string $device, int $chip_select): FakeBMPOnSPI
    {
        $key = "{$device}:{$chip_select}";

        return $this->selects[$key] = new FakeBMPOnSPI($this->chips[$key] ??= new FakeBMPChip, $chip_select);
    }

    protected function closeConnection(mixed $handle): void {}
}
