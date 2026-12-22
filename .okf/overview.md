---
type: Module
title: Package
description: Identity, requires, classes, the two chips, wiring config and errors.
tags: [overview, sensor, i2c, spi, bmp280, bme280]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-21T23:30:00Z }
sources:
  - id: base
    resource: src/BMP.php
    title: BMP
  - id: chip
    resource: src/Enums/BMPChip.php
    title: BMPChip
  - id: factory
    resource: src/Concerns/ConjuresBMP.php
    title: ConjuresBMP
---

# Identity

`dept-of-scrapyard-robotics/bmp` 0.12.0, namespace `DeptOfScrapyardRobotics\Sensors\BMP\`. Requires `gpio/contracts`, `gpio/integrated-circuits`, `gpio/nuts-and-bolts` and `venusian-voyager/nuts-and-bolts`, `venusian-voyager/vessel` ^0.12.0.

# Classes

| Class | Role |
|---|---|
| `BMP` | abstract `Bootable` + `Sensor`: boot, `measure()`, `trigger()`, `collect()`, `configure()`, `reset()` |
| `BMP280`, `BME280` | name their `BMPChip`[^chip] |
| `BMPTransport`, `BMPI2CTransport`, `BMPSPITransport` | register reads and writes |
| `BMPCalibration` | the trimming values and the compensation formulas |
| `BMPReading` | `celsius`, `pascals`, `relative_humidity`; `hectopascals()`, `altitude()`, `seaLevelPressure()`, `dewPoint()` |
| `BMPStatus`, `BMPControl`, `BMPConfig` | the registers as named fields |

# The two chips

| | BMP280 | BME280 |
|---|---|---|
| ID | 0x58 | 0x60 |
| Data | 6 bytes | 8, humidity last |
| Two longest standby codes | 2000, 4000 ms | 10, 20 ms |

Conjuring one where the other is wired throws, naming the chip found.

# Wiring config

`circuits.bmp280` and `circuits.bme280`, each with an `i2c` and an `spi` entry whose keys are exactly the factory's parameters.[^factory] SPI opens a bus in mode 0 and shares one in mode 0 or 3.

# Errors

`BMPException` (→ `CircuitException`) for every refusal. SPI has no acknowledge, so a missing chip shows there as a wrong ID.

# Related

* [measuring](/measuring.md)

[^chip]: BMPChip
[^factory]: ConjuresBMP
