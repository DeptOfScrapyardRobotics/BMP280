<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support;

use GeneralPurposeIO\I2C\I2CConnectionDriver;
use GeneralPurposeIO\I2C\I2CConnectionFactory;

/** Hands out the chip at each address, keyed device:address. */
final class FakeI2CConnectionDriver extends I2CConnectionDriver
{
    /** @var list<string|int> every bus connectTo() opened */
    public array $opened = [];

    /** @var array<string, FakeBMPChip> */
    public array $chips = [];

    protected function newConnection(int|string $device): I2CConnectionFactory
    {
        $this->opened[] = $device;

        return new FakeI2CConnectionFactory($device, $this);
    }

    protected function getTransport(string|int $device, int $slave_address): FakeBMPOnI2C
    {
        return new FakeBMPOnI2C($this->chips["{$device}:{$slave_address}"] ??= new FakeBMPChip, $slave_address);
    }

    protected function closeConnection(mixed $handle): void {}
}
