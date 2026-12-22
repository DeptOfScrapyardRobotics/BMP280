<?php

namespace DeptOfScrapyardRobotics\Sensors\BMP;

use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPConfig;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPControl;
use DeptOfScrapyardRobotics\Sensors\BMP\Breakouts\BMPStatus;
use DeptOfScrapyardRobotics\Sensors\BMP\Concerns\ConjuresBMP;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPChip;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPMode;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPOversampling;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPRegister;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPReset;
use DeptOfScrapyardRobotics\Sensors\BMP\Enums\BMPTiming;
use DeptOfScrapyardRobotics\Sensors\BMP\Transports\BMPTransport;
use GeneralPurposeIO\Contracts\IntegratedCircuits\Sensor;
use GeneralPurposeIO\IntegratedCircuits\Bootable;

/**
 * A Bosch BMP280 or BME280 on I2C or SPI. Asleep between measurements by default: measure() blocks for one, while
 * trigger() and collect() split it for an event loop. In NORMAL mode the chip measures on its own and both return the
 * latest one.
 *
 * The driver is the chip's only writer, so it keeps the settings it last wrote.
 */
abstract class BMP extends Bootable implements Sensor
{
    use ConjuresBMP;

    private ?BMPCalibration $calibration = null;

    /**
     * @param  BMPControl  $control  oversampling, and the mode the chip rests in: SLEEP or NORMAL
     * @param  BMPOversampling|null  $humidity  a BME280's; once when null
     *
     * @throws BMPException when temperature is skipped, or a chip without humidity is given its oversampling
     */
    public function __construct(
        protected readonly BMPTransport $transport,
        protected BMPControl $control = new BMPControl,
        protected BMPConfig $config = new BMPConfig,
        protected ?BMPOversampling $humidity = null,
        bool $boot_now = false,
    ) {
        $this->accept($control, $config, $humidity);

        parent::__construct($boot_now);
    }

    abstract public static function chip(): BMPChip;

    public function transport(): BMPTransport
    {
        return $this->transport;
    }

    /**
     * One measurement, taken now; in NORMAL mode, the latest the chip took.
     *
     * @throws BMPException when the chip does not answer or takes longer than its settings allow
     */
    public function measure(): BMPReading
    {
        if ($this->control->mode === BMPMode::SLEEP) {
            $this->trigger();
        }

        $limit = 2 * $this->measurementMicroseconds() + BMPTiming::START_UP_LIMIT->microseconds();
        $started = hrtime(true);

        while (is_null($reading = $this->collect())) {
            if (hrtime(true) - $started >= $limit * 1000) {
                throw BMPException::stillBusy('measurement', $limit);
            }

            usleep(BMPTiming::POLL->microseconds());
        }

        return $reading;
    }

    /** Starts one measurement and returns at once. In NORMAL mode the chip is measuring already, and this does nothing. */
    public function trigger(): void
    {
        if ($this->control->mode === BMPMode::SLEEP) {
            $this->transport->write([[BMPRegister::CTRL_MEAS, $this->control->in(BMPMode::FORCED)->toByte()]]);
        }
    }

    /**
     * The measurement trigger() started, or null while it runs; in NORMAL mode the latest, or null before the first.
     * STATUS and CTRL_MEAS, then the data, in one transaction: a triggered measurement is done once the chip has put
     * itself back to SLEEP.
     *
     * @throws BMPException when the chip does not answer
     */
    public function collect(): ?BMPReading
    {
        $calibration = $this->calibration();
        [$state, $data] = $this->transport->reads([[BMPRegister::STATUS, 2], [BMPRegister::DATA, static::chip()->dataLength()]]);

        $running = BMPStatus::fromByte(ord($state[0]))->measuring || BMPControl::fromByte(ord($state[1]))->mode !== BMPMode::SLEEP;
        $raw = unpack('C*', $data);
        $temperature = $raw[4] << 12 | $raw[5] << 4 | $raw[6] >> 4;

        // 0x80000 is what the data registers hold from a reset until the first measurement.
        if (($this->control->mode === BMPMode::SLEEP && $running) || $temperature === 0x80000) {
            return null;
        }

        $fine = $calibration->fine($temperature);

        return new BMPReading(
            $calibration->celsius($fine),
            $this->control->pressure === BMPOversampling::SKIPPED ? null : $calibration->pascals($raw[1] << 12 | $raw[2] << 4 | $raw[3] >> 4, $fine),
            $this->humidityOversampling() === BMPOversampling::SKIPPED ? null : $calibration->relativeHumidity($raw[7] << 8 | $raw[8], $fine),
        );
    }

    /**
     * Writes new settings, in one transaction: to SLEEP first, since the chip may ignore CONFIG in any other mode, and
     * CTRL_MEAS last, which takes CTRL_HUM on. What is not given stays as it is.
     *
     * @throws BMPException when the chip cannot take them, or does not answer
     */
    public function configure(?BMPControl $control = null, ?BMPConfig $config = null, ?BMPOversampling $humidity = null): static
    {
        $control ??= $this->control;
        $config ??= $this->config;
        $humidity ??= $this->humidity;
        $this->accept($control, $config, $humidity);

        $pairs = [[BMPRegister::CTRL_MEAS, $control->in(BMPMode::SLEEP)->toByte()], [BMPRegister::CONFIG, $config->toByte()]];

        if (static::chip()->measuresHumidity()) {
            $pairs[] = [BMPRegister::CTRL_HUM, ($humidity ?? BMPOversampling::X1)->value];
        }

        $this->transport->write([...$pairs, [BMPRegister::CTRL_MEAS, $control->toByte()]]);
        [$this->control, $this->config, $this->humidity] = [$control, $config, $humidity];

        return $this;
    }

    /** The oversampling and the mode the chip rests in, as last written. */
    public function control(): BMPControl
    {
        return $this->control;
    }

    /** The standby time and the filter, as last written. */
    public function config(): BMPConfig
    {
        return $this->config;
    }

    /** SKIPPED on a chip that measures none. */
    public function humidityOversampling(): BMPOversampling
    {
        return static::chip()->measuresHumidity() ? $this->humidity ?? BMPOversampling::X1 : BMPOversampling::SKIPPED;
    }

    /** The longest one measurement takes at these settings, by the data sheets' formula. */
    public function measurementMicroseconds(): int
    {
        $time = 1_250 + 2_300 * $this->control->temperature->samples();

        foreach ([$this->control->pressure, $this->humidityOversampling()] as $oversampling) {
            $time += $oversampling === BMPOversampling::SKIPPED ? 0 : 2_300 * $oversampling->samples() + 575;
        }

        return $time;
    }

    /** The chip's trimming values, read once. */
    public function calibration(): BMPCalibration
    {
        if (! is_null($this->calibration)) {
            return $this->calibration;
        }

        $runs = [[BMPRegister::CALIBRATION, 24], ...(static::chip()->measuresHumidity() ? [[BMPRegister::HUMIDITY_1, 1], [BMPRegister::HUMIDITY_2, 7]] : [])];
        $reads = $this->transport->reads($runs);

        return $this->calibration = BMPCalibration::fromBytes($reads[0], isset($reads[1]) ? $reads[1].$reads[2] : null);
    }

    public function status(): BMPStatus
    {
        return BMPStatus::fromByte(ord($this->transport->read(BMPRegister::STATUS)));
    }

    public function chipId(): int
    {
        return ord($this->transport->read(BMPRegister::ID));
    }

    /**
     * Restarts the chip as a power cycle does, waits until its trimming values are in place, and writes the settings
     * again.
     *
     * @throws BMPException when it does not answer, or stays busy
     */
    public function reset(): static
    {
        $this->transport->write([[BMPRegister::RESET, BMPReset::POWER_ON->value]]);
        usleep(BMPTiming::START_UP->microseconds());
        $started = hrtime(true);

        while ($this->status()->copying) {
            if (hrtime(true) - $started >= BMPTiming::START_UP_LIMIT->microseconds() * 1000) {
                throw BMPException::stillBusy('reset', BMPTiming::START_UP_LIMIT->microseconds());
            }

            usleep(BMPTiming::POLL->microseconds());
        }

        return $this->configure();
    }

    /** The bus connection belongs to its driver and stays open. */
    public function close(): void
    {
        $this->transport->close();
    }

    /**
     * Checks the chip ID, restarts the chip, writes the settings and reads the trimming values.
     *
     * @throws BMPException when the chip is missing, or is another one
     */
    protected function _boot(): void
    {
        if (($id = $this->chipId()) !== static::chip()->id()) {
            throw BMPException::invalidChipId($id, static::chip());
        }

        $this->reset()->calibration();
    }

    private function accept(BMPControl $control, BMPConfig $config, ?BMPOversampling $humidity): void
    {
        if ($control->temperature === BMPOversampling::SKIPPED) {
            throw BMPException::temperatureNeeded();
        }

        if ($control->mode === BMPMode::FORCED) {
            throw BMPException::restsInForced();
        }

        if ($config->three_wire) {
            throw BMPException::threeWire();
        }

        if (! is_null($humidity) && ! static::chip()->measuresHumidity()) {
            throw BMPException::noHumidity(static::chip());
        }
    }
}
