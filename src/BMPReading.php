<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

/**
 * One measurement: temperature in °C, pressure in Pa and relative humidity in percent. Pressure or humidity is null
 * when the chip did not measure it.
 */
final readonly class BMPReading
{
    public function __construct(
        public float $celsius,
        public ?float $pascals = null,
        public ?float $relative_humidity = null,
    ) {}

    public function fahrenheit(): float
    {
        return $this->celsius * 9 / 5 + 32;
    }

    public function kelvin(): float
    {
        return $this->celsius + 273.15;
    }

    /** @throws BMPException when pressure was not measured */
    public function hectopascals(): float
    {
        return $this->pressure() / 100;
    }

    /**
     * Metres above the sea, by the international barometric formula. As good as $sea_level_hpa, which moves with the
     * weather: 1 hPa is about 8 m.
     *
     * @throws BMPException when pressure was not measured
     */
    public function altitude(float $sea_level_hpa = 1013.25): float
    {
        return 44_330 * (1 - ($this->hectopascals() / $sea_level_hpa) ** (1 / 5.255));
    }

    /**
     * What the pressure would be at the sea, in hPa, measured $altitude metres above it: altitude()'s argument.
     *
     * @throws BMPException when pressure was not measured
     */
    public function seaLevelPressure(float $altitude): float
    {
        return $this->hectopascals() / (1 - $altitude / 44_330) ** 5.255;
    }

    /**
     * The temperature, in °C, at which this air would start to condense: the Magnus formula with Sonntag's constants.
     *
     * @throws BMPException when humidity was not measured
     */
    public function dewPoint(): float
    {
        $humidity = $this->relative_humidity ?? throw BMPException::notMeasured('humidity');
        $b = 17.62;
        $c = 243.12;
        $gamma = log(max($humidity, 0.01) / 100) + $b * $this->celsius / ($c + $this->celsius);

        return $c * $gamma / ($b - $gamma);
    }

    private function pressure(): float
    {
        return $this->pascals ?? throw BMPException::notMeasured('pressure');
    }
}
