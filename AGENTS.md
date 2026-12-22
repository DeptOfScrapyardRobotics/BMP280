# Agent guidelines — dept-of-scrapyard-robotics/bmp

## Knowledge Bundle (OKF)

This package ships an Open Knowledge Format bundle at [`.okf/`](.okf/) (excluded from the Composer dist via `.gitattributes` `export-ignore`). Before changing code or advising on this package: read [`.okf/index.md`](.okf/index.md) first, open only the concepts the task needs, prefer `status: stable` over `draft`. When you learn something durable, update the affected concept(s), bump `generated.at`, and append [`.okf/log.md`](.okf/log.md); new or changed concepts stay `status: draft` until a human verifies them. The bundle documents the package, never a session.

Do **not** create `.okf` folders under `src/*` — knowledge for this package lives at the package root only. Catalog, transport and adapter semantics belong to `scrapyard-io/framework`'s bundle, point there, do not restate them here.

## Where this package sits

`ext-chardev` / `ext-ftdi` → `microscrap/scrapyard-*` → `scrapyard-io/framework` (protocol managers, transports, transactions, the circuit catalog) → **`dept-of-scrapyard-robotics/bmp`** (sensor driver) → apps.

## Package rules (quick) — 0.12.x

- Composer: `dept-of-scrapyard-robotics/bmp` **0.12.0**. PHP `~8.4.27||^8.5.12`. Namespace `DeptOfScrapyardRobotics\Sensors\BMP\` → `src/`.
- **Requires split components only**: `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts`, `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel`. Never `scrapyard-io/framework` or `venusian/framework`. `gpio/i2c` and the adapters are `suggest`.
- **One driver, two chips.** `BMP` holds the protocol; `BMP280` and `BME280` only name their `BMPChip`, which says what differs: the ID, humidity and the data length.
- **Chip = `Bootable` + `Sensor`.** Boot: ID, reset, wait for the trimming values, settings, read the trimming values.
- **One checked transaction per call** in `BMPTransport`. Reads step through registers; writes are register and byte pairs. `BMPI2CTransport` and `BMPSPITransport` differ only in the register byte.
- **Settings go through sleep.** `configure()` writes CTRL_MEAS asleep, CONFIG, CTRL_HUM, then CTRL_MEAS, in one transaction.
- **A triggered measurement is done when CTRL_MEAS reads SLEEP again**, not when STATUS alone says so: STATUS may not show a measurement that has only just been started.
- **Factories are the config shape.** `ConjuresBMP::i2c()` and `spi()` parameters are exactly the config entries' keys; `humidity_oversampling` is in the BME280's alone. A test holds them together.
- **Config** merges under `circuits.bmp280` and `circuits.bme280`; publish tag `bmp-config`. Package defaults are `driver => 'none'`.
- **Exceptions** descend from `GeneralPurposeIO\Contracts\IntegratedCircuits\CircuitException`.
- Enums FULLY UPPERCASE cases. No class constants. `is_null($x)` over `$x === null`.

## Verification

```bash
vendor/bin/pest            # a register model of the chip; no hardware
```

Run it as `.okf/runbooks/testing.md` describes, under PHP 8.4, 8.5 and 8.6 before every commit. CI runs those three on Ubuntu 24.04 and nothing else: the suite talks to fakes, so another system or a thread-safe build proves nothing about the chip. Suites stay hardware-free; `.okf/runbooks/hardware-smoke.md` has the live check.

Hardware truth: a BMP280 at `0x76` on an FT232H (driver `ftdi`), over I2C. SPI and the BME280 are proven only against the register model.
