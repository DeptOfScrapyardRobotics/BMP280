<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Transports;

use DeptOfScrapyardRobotics\Sensors\BMP\BMPException;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPRegister;
use GeneralPurposeIO\Contracts\Core\GPIOLevelException;
use GeneralPurposeIO\Contracts\I2C\I2CTransport;
use GeneralPurposeIO\Contracts\NutsAndBolts\Transaction;
use GeneralPurposeIO\Contracts\NutsAndBolts\TransactionOutcome;
use GeneralPurposeIO\Contracts\SPI\SPITransport;
use GeneralPurposeIO\NutsAndBolts\TransactionRunner;

/**
 * The chip's registers over its bus. Every call is one checked transaction. A read steps to the next register on each
 * byte; a write does not, so each byte goes out behind its own register address, as many pairs as are given.
 */
abstract class BMPTransport
{
    public function __construct(
        protected readonly I2CTransport|SPITransport $bus,
    ) {}

    /** The register byte that starts a read, or stands before a written byte. */
    abstract protected function addressing(BMPRegister $register, bool $read): string;

    public function bus(): I2CTransport|SPITransport
    {
        return $this->bus;
    }

    /** @throws BMPException when the bus does not take it */
    public function read(BMPRegister $register, int $length = 1): string
    {
        return $this->reads([[$register, $length]])[0];
    }

    /**
     * Several reads in one transaction, in the order given, the bus released between them.
     *
     * @param  list<array{BMPRegister, int}>  $runs  each read's first register and length
     * @return list<string> one string per run
     *
     * @throws BMPException when the bus does not take it
     */
    public function reads(array $runs): array
    {
        $transaction = new Transaction;

        foreach ($runs as [$register, $length]) {
            ($transaction->isEmpty() ? $transaction : $transaction->release())->write($this->addressing($register, true))->read($length);
        }

        return $this->run($transaction, 'read of '.$this->names($runs))->reads;
    }

    /**
     * @param  list<array{BMPRegister, int}>  $pairs  each register and the byte it takes, written in this order
     *
     * @throws BMPException when the bus does not take it
     */
    public function write(array $pairs): void
    {
        $bytes = implode('', array_map(fn (array $pair): string => $this->addressing($pair[0], false).chr($pair[1]), $pairs));

        $this->run((new Transaction)->write($bytes), 'write of '.$this->names($pairs));
    }

    /** The bus connection belongs to its driver and stays open. */
    public function close(): void {}

    /** @param  list<array{BMPRegister, int}>  $runs */
    private function names(array $runs): string
    {
        return implode(', ', array_map(fn (array $run): string => $run[0]->name, $runs));
    }

    private function run(Transaction $transaction, string $what): TransactionOutcome
    {
        try {
            $outcome = TransactionRunner::run($this->bus, $transaction);
        } catch (GPIOLevelException $refusal) {
            throw BMPException::busCannotSend($this->bus::class, $refusal);
        }

        return $outcome->completed ? $outcome : throw BMPException::refused($what);
    }
}
