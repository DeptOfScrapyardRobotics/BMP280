<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support;

use GeneralPurposeIO\Contracts\NutsAndBolts\SegmentKind;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transacts;
use GeneralPurposeIO\SPI\SPITransport;

/**
 * The chip on a chip select. The first byte of a selection has bit 7 set for a read; a write is pairs of a register
 * with bit 7 clear and its byte. The chip puts bit 7 back itself: every register is at 0x80 or above. An absent chip
 * leaves the line high, as a pulled-up MISO reads.
 */
final class FakeBMPOnSPI extends SPITransport implements Transacts
{
    /** @var list<string> the bytes of each write segment, as hex */
    public array $sent = [];

    public function __construct(public readonly FakeBMPChip $chip, int $chip_select = 0)
    {
        parent::__construct($chip_select);
    }

    public function transact(Transaction $transaction): TransactionOutcome
    {
        $this->chip->begin();
        $pointer = 0;
        $reads = [];

        foreach ($transaction->segments() as $segment) {
            if ($segment->kind === SegmentKind::READ) {
                $reads[] = $this->chip->present ? $this->chip->read($pointer, $segment->length) : str_repeat("\xFF", $segment->length);
            } elseif ($segment->kind === SegmentKind::WRITE) {
                $this->sent[] = bin2hex($segment->bytes);
                $pointer = ord($segment->bytes[0]);

                foreach ($pointer & 0x80 ? [] : str_split($segment->bytes, 2) as $pair) {
                    $this->chip->write(ord($pair[0]) | 0x80, ord($pair[1]));
                }
            }
        }

        return TransactionOutcome::completed($reads);
    }

    public function handle(): string
    {
        return 'fake';
    }

    public function read(int $len): array|false
    {
        return false;
    }

    public function write(array|string $data): int
    {
        return -1;
    }

    public function transfer(array|string $data): array|false
    {
        return false;
    }

    public function writeRead(array|string $bytes_to_write, int $bytes_to_read): array|false
    {
        return false;
    }

    public function speed(int $hz): static
    {
        $this->hz = $hz;

        return $this;
    }

    protected function beginSelection(): void {}

    protected function endSelection(): void {}

    protected function release(): void {}
}
