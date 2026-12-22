---
type: Runbook
title: Hardware smoke
description: What to run on a real chip, and the state of the FT232H bench.
tags: [hardware, smoke, ft232h, spi]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-21T23:30:00Z }
sources:
  - id: base
    resource: src/BMP.php
    title: BMP
---

# Rule

The Pest suite stays hardware-free. The chip is proven by a script outside this repo.

# State

I2C: run on 2026-12-21 on a Mac + FT232H, driver `ftdi`, address `0x76`, ID `0x58`, at 100 and 400 kHz. Expected numbers: [live reference](/measuring.md#live-reference).

SPI, and the BME280 on either bus: not run on hardware. SPI needs the FT232H board's D1 and D2 apart (I2C switch off).

# Steps

1. I2C: SCL on D0, SDA on D1 and D2 (I2C switch on), `BMP280::i2c('ftdi', 'ft232h')`.
2. SPI: I2C switch off; SCK on D0, SDI on D1, SDO on D2, CS on D4, `BMP280::spi('ftdi', 'ft232h', chip_select: 0)`.
3. Five `measure()` calls, timed; `trigger()` and `collect()`; NORMAL mode; `configure()` with a filter; `reset()`.
4. Compare the pressure with a local weather station's, brought to the bench's altitude.
