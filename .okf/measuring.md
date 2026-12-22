---
type: Module
title: Measuring
description: Boot, trigger and collect, normal mode, settings and compensation.
tags: [measuring, timing, compensation]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-21T23:30:00Z }
sources:
  - id: base
    resource: src/BMP.php
    title: BMP
  - id: calibration
    resource: src/BMPCalibration.php
    title: BMPCalibration
---

# Boot

ID, reset, 2 ms, STATUS until the trimming values are copied, settings, trimming values. Blank trimming values are refused.

# A measurement

`trigger()` writes CTRL_MEAS with FORCED. `collect()` reads STATUS and CTRL_MEAS, then the data, in one transaction: null until the chip has put itself back to SLEEP. STATUS alone would not do: straight after a trigger the bench's BMP280 did not show the measurement once in a hundred, while CTRL_MEAS already read FORCED. `measure()` triggers and polls every 2 ms, giving up after twice the data sheets' longest time and 50 ms.

In NORMAL mode the chip measures on its own; `trigger()` does nothing and `collect()` returns the latest, or null while the data registers still hold their reset value, 0x80000.

# Settings

`configure()` goes through SLEEP in one transaction, because the chip may ignore CONFIG otherwise, and writes CTRL_MEAS last, which takes CTRL_HUM on.

# Compensation

The data sheets' floating-point formulas.[^calibration] The BMP280 sheet's worked example gives 25.08 °C and 100653.27 Pa. The suite also checks all three quantities against the sheets' integer formulas, cold, warm and hot, and on raw counts read from the bench's BMP280.

# Live reference

BMP280 on the FT232H over I2C, `scrapyard-ftdi` 0.12.0, 2026-12-21, 100 and 400 kHz alike:

| | |
|---|---|
| connect and boot | 14 ms at 100 kHz, 7 ms at 400 kHz |
| `measure()` at the defaults (43.2 ms at most) | 38 to 41 ms |
| readings | 25.7 to 26.0 °C, 1019.8 to 1019.9 hPa |

Not compared with a reference barometer or thermometer.

# Related

* [overview](/overview.md)

[^calibration]: BMPCalibration
