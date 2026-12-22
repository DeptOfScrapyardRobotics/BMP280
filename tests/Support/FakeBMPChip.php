<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP\Tests\Support;

/**
 * The chip's registers as the data sheets give them, behind either fake bus. A reset puts CTRL_HUM, CTRL_MEAS and
 * CONFIG at zero and the data at 0x80000, and keeps im_update set for $copying reads of STATUS. A forced measurement
 * runs for $reads_per_measurement reads of STATUS, lands and goes back to sleep; in normal mode one lands as often.
 * CTRL_HUM is taken on at a write to CTRL_MEAS, CONFIG is ignored outside sleep, and a quantity whose oversampling is
 * zero reads 0x80000 (0x8000 for humidity). The trimming values and raw counts are the BMP280 data sheet's worked
 * example, 25.08 °C and 100653 Pa, with humidity values typical of a BME280.
 */
final class FakeBMPChip
{
    /** @var array<int, int> */
    public array $registers = [];

    /** @var list<list<string>> each transaction's conversations: "w F4 55", "r F3 2" */
    public array $transactions = [];

    public int $temperature = 519_888;

    public int $pressure = 415_148;

    public int $humidity = 28_000;

    public int $reads_per_measurement = 2;

    /** STATUS reads after a start that do not show it yet: the bench's BMP280 did so once in a hundred. */
    public int $unseen_reads = 0;

    public int $copying = 1;

    public bool $present = true;

    private int $countdown = 0;

    private int $copies_left = 0;

    private int $unseen_left = 0;

    public function __construct(int $id = 0x58)
    {
        $this->registers = array_fill(0, 0x100, 0);
        $this->registers[0xD0] = $id;
        $this->load(0x88, pack('v12', 27504, 26435, -1000 & 0xFFFF, 36477, -10685 & 0xFFFF, 3024, 2855, 140, -7 & 0xFFFF, 15500, -14600 & 0xFFFF, 6000));

        if ($id === 0x60) {
            // H1 75, H2 362, H3 0, H4 324, H5 50, H6 30
            $this->load(0xA1, "\x4B");
            $this->load(0xE1, "\x6A\x01\x00\x14\x24\x03\x1E");
        }

        $this->powerOn();
    }

    public function load(int $register, string $bytes): void
    {
        foreach (str_split($bytes) as $offset => $byte) {
            $this->registers[$register + $offset] = ord($byte);
        }
    }

    /** A transaction starts: its conversations are logged together. */
    public function begin(): void
    {
        $this->transactions[] = [];
    }

    public function read(int $register, int $length): string
    {
        $this->log(sprintf('r %02X %d', $register, $length));

        if ($register <= 0xF3 && $register + $length > 0xF3) {
            $this->tick();
        }

        return pack('C*', ...array_slice($this->registers, $register, $length));
    }

    public function write(int $register, int $byte): void
    {
        $this->log(sprintf('w %02X %02X', $register, $byte));
        $mode = $this->registers[0xF4] & 0b11;

        if ($register === 0xE0) {
            $byte === 0xB6 && $this->powerOn();
        } elseif ($register === 0xF5) {
            $mode === 0 && $this->registers[0xF5] = $byte;
        } elseif ($register === 0xF4) {
            $this->registers[0xF4] = $byte;
            $this->countdown = $this->reads_per_measurement;
            $this->unseen_left = $this->unseen_reads;
        } elseif ($register === 0xF2) {
            $this->registers[0xF2] = $byte;
        }
    }

    private function log(string $entry): void
    {
        $this->transactions[array_key_last($this->transactions)][] = $entry;
    }

    private function powerOn(): void
    {
        [$this->registers[0xF2], $this->registers[0xF4], $this->registers[0xF5]] = [0, 0, 0];
        $this->load(0xF7, "\x80\x00\x00\x80\x00\x00\x80\x00");
        $this->copies_left = $this->copying;
        $this->registers[0xF3] = 0;
    }

    private function tick(): void
    {
        $copying = $this->copies_left > 0;
        $this->copies_left = max(0, $this->copies_left - 1);
        $measuring = ($this->registers[0xF4] & 0b11) !== 0;

        if ($measuring && --$this->countdown <= 0) {
            $this->land();
            $measuring = ($this->registers[0xF4] & 0b11) === 0b11;
        }

        $unseen = $this->unseen_left > 0;
        $this->unseen_left = max(0, $this->unseen_left - 1);
        $this->registers[0xF3] = ($measuring && ! $unseen ? 0x08 : 0) | ($copying ? 0x01 : 0);
    }

    private function land(): void
    {
        $control = $this->registers[0xF4];
        $temperature = $control >> 5 ? $this->temperature : 0x80000;
        $pressure = $control >> 2 & 0b111 ? $this->pressure : 0x80000;
        $humidity = $this->registers[0xF2] & 0b111 ? $this->humidity : 0x8000;

        $this->load(0xF7, substr(pack('N', $pressure << 4), 1).substr(pack('N', $temperature << 4), 1).pack('n', $humidity));
        $this->countdown = $this->reads_per_measurement;

        if (($control & 0b11) !== 0b11) {
            $this->registers[0xF4] = $control & 0b11111100;
        }
    }
}
