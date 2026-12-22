---
okf_version: "0.2"
---

# dept-of-scrapyard-robotics/bmp

BMP280 and BME280 driver for `scrapyard-io/framework` 0.12. I2C or SPI, conjured from config, every register read and write one checked transaction.

Read this index first, open only the concepts the task needs. Every concept is `status: draft` until a human verifies it.

# Concepts

* [Package](overview.md) - identity, requires, classes, the two chips, wiring config, errors.
* [Measuring](measuring.md) - boot, trigger and collect, normal mode, settings, compensation, live reference.

# Runbooks

* [Testing](runbooks/testing.md) - the register model, PHP 8.4 to 8.6, CI on Ubuntu.
* [Hardware smoke](runbooks/hardware-smoke.md) - the BMP280 on the FT232H over I2C; SPI still to run.

# Log

* [log.md](log.md)
