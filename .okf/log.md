# dept-of-scrapyard-robotics/bmp Update Log

## 2026-12-21
* **Version**: 0.12.0, rebuilt from 0.7 on `gpio/*` ^0.12.0. New namespace layout, the BME280, `measure()`, `trigger()`, `collect()`, `configure()`, the circuit catalog, CI, this bundle.
* **Correction**: 0.7 cut the fine temperature to a whole number before working out pressure; the data sheet's floating-point formula keeps it.
* **Correction**: 0.7 read temperature and pressure on their own, so in normal mode one could be from an older measurement than the other; both now come in one read.
* **Verified**: live on the FT232H's BMP280 over I2C at 100 and 400 kHz. SPI and the BME280 have not been run on hardware.
* **Update**: the suite covers a STATUS that is late to show a measurement, and checks the compensation against the data sheets' integer formulas and the bench chip's raw counts. CI runs PHP 8.4, 8.5 and 8.6 on Ubuntu 24.04 only.
