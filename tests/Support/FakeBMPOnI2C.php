<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support;

use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;
use GeneralPurposeIO\I2C\I2CTransport;

/**
 * The chip at its I2C address. The first byte after a START or a release is a register: alone it starts a read, else
 * it takes the byte after it, and every two bytes more are another register and its byte.
 */
final class FakeBMPOnI2C extends I2CTransport implements Transacts
{
    public function __construct(public readonly FakeBMPChip $chip, int $address = 0x76)
    {
        parent::__construct($address);
    }

    public function transact(Transaction $transaction): TransactionOutcome
    {
        $this->chip->begin();

        if (! $this->chip->present) {
            return TransactionOutcome::refused(0);
        }

        $pointer = 0;
        $reads = [];

        foreach ($transaction->segments() as $segment) {
            if ($segment->kind === SegmentKind::READ) {
                $reads[] = $this->chip->read($pointer, $segment->length);
            } elseif ($segment->kind === SegmentKind::WRITE) {
                $pointer = ord($segment->bytes[0]);

                foreach (strlen($segment->bytes) > 1 ? str_split($segment->bytes, 2) : [] as $pair) {
                    $this->chip->write(ord($pair[0]), ord($pair[1]));
                }
            }
        }

        return TransactionOutcome::completed($reads);
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function probe(): bool
    {
        return $this->chip->present;
    }

    public function read(int $len): array|false
    {
        return false;
    }

    public function write(array|string $data): int
    {
        return -1;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function bulkWrite(array|string $messages): array|false
    {
        return false;
    }

    protected function release(): void {}
}
