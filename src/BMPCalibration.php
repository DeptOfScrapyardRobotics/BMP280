<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

/**
 * The trimming values Bosch wrote into this one chip, and the data sheets' floating-point formulas that turn its raw
 * counts into °C, Pa and %.
 */
final readonly class BMPCalibration
{
    /**
     * @param  array{T1: int, T2: int, T3: int}  $temperature
     * @param  array{P1: int, P2: int, P3: int, P4: int, P5: int, P6: int, P7: int, P8: int, P9: int}  $pressure
     * @param  array{H1: int, H2: int, H3: int, H4: int, H5: int, H6: int}|null  $humidity  the BME280's
     */
    public function __construct(
        public array $temperature,
        public array $pressure,
        public ?array $humidity = null,
    ) {}

    /**
     * @param  string  $bytes  the 24 from CALIBRATION
     * @param  string|null  $humidity  the one from HUMIDITY_1, then the seven from HUMIDITY_2
     *
     * @throws BMPException when the values are blank, which no real chip's are
     */
    public static function fromBytes(string $bytes, ?string $humidity = null): self
    {
        if (in_array(trim($bytes, "\0"), ['', str_repeat("\xFF", 24)], true)) {
            throw BMPException::blankCalibration();
        }

        $words = array_values(unpack('v12', $bytes));
        $signed = fn (int $at): int => self::signed($words[$at], 16);

        return new self(
            ['T1' => $words[0], 'T2' => $signed(1), 'T3' => $signed(2)],
            [
                'P1' => $words[3] ?: throw BMPException::blankCalibration(),
                'P2' => $signed(4), 'P3' => $signed(5), 'P4' => $signed(6), 'P5' => $signed(7),
                'P6' => $signed(8), 'P7' => $signed(9), 'P8' => $signed(10), 'P9' => $signed(11),
            ],
            is_null($humidity) ? null : self::humidity($humidity),
        );
    }

    /** $raw's 20 bits as the fine temperature the other two formulas start from: 5120 to the °C. */
    public function fine(int $raw): float
    {
        ['T1' => $t1, 'T2' => $t2, 'T3' => $t3] = $this->temperature;

        return ($raw / 16_384 - $t1 / 1024) * $t2 + ($raw / 131_072 - $t1 / 8192) ** 2 * $t3;
    }

    public function celsius(float $fine): float
    {
        return $fine / 5120;
    }

    /** $raw's 20 bits in Pa. */
    public function pascals(int $raw, float $fine): float
    {
        $p = $this->pressure;
        $x = $fine / 2 - 64_000;
        $offset = ($x * $x * $p['P6'] / 32_768 + $x * $p['P5'] * 2) / 4 + $p['P4'] * 65_536;
        $sensitivity = (1 + ($p['P3'] * $x * $x / 524_288 + $p['P2'] * $x) / 524_288 / 32_768) * $p['P1'];
        $pascals = (1_048_576 - $raw - $offset / 4096) * 6250 / $sensitivity;

        return $pascals + ($p['P9'] * $pascals * $pascals / 2_147_483_648 + $pascals * $p['P8'] / 32_768 + $p['P7']) / 16;
    }

    /** $raw's 16 bits in percent, held to 0 to 100. */
    public function relativeHumidity(int $raw, float $fine): float
    {
        $h = $this->humidity ?? throw BMPException::notMeasured('humidity');
        $x = $fine - 76_800;
        $percent = ($raw - ($h['H4'] * 64 + $h['H5'] / 16_384 * $x))
            * ($h['H2'] / 65_536 * (1 + $h['H6'] / 67_108_864 * $x * (1 + $h['H3'] / 67_108_864 * $x)));

        return max(0.0, min(100.0, $percent * (1 - $h['H1'] * $percent / 524_288)));
    }

    /** H4 and H5 are 12 bits each and share a byte. */
    private static function humidity(string $bytes): array
    {
        [$h1, $h2_low, $h2_high, $h3, $h4_high, $shared, $h5_high, $h6] = array_values(unpack('C8', $bytes));

        return [
            'H1' => $h1,
            'H2' => self::signed($h2_high << 8 | $h2_low, 16),
            'H3' => $h3,
            'H4' => self::signed($h4_high << 4 | $shared & 0x0F, 12),
            'H5' => self::signed($h5_high << 4 | $shared >> 4, 12),
            'H6' => self::signed($h6, 8),
        ];
    }

    private static function signed(int $value, int $bits): int
    {
        return $value >> ($bits - 1) & 1 ? $value - (1 << $bits) : $value;
    }
}
