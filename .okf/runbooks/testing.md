---
type: Runbook
title: Testing
description: The suite on a register model of the chip and fake buses, on the published 0.12 components; CI on Ubuntu.
tags: [testing, pest, ci]
status: draft
generated: { by: claude-opus/5.6, at: 2026-12-21T23:30:00Z }
sources:
  - id: pest
    resource: tests/Pest.php
    title: tests/Pest.php
  - id: support
    resource: tests/Support/
    title: tests/Support
---

# Rule

No hardware. `FakeBMPChip` answers as the data sheets say: the reset values, a measurement that takes a few STATUS reads, CONFIG ignored outside sleep, CTRL_HUM. Its raw counts are the BMP280 data sheet's worked example. The compensation is also checked against the data sheets' integer formulas. The fake buses implement `Transacts` and log each transaction, so tests count them.

# Running it

The `gpio/*` and `venusian-voyager/*` 0.12 components are on Packagist, so the suite needs no path repository:

* `composer update`, then `vendor/bin/pest`, both with the PHP under test. A release covers PHP 8.4, 8.5 and 8.6. Composer resolves for the PHP that runs it, so update again when the series changes.
* Afterwards delete `vendor/` and `composer.lock`: the repo keeps neither. A scratch copy keeps them out of it; make the copy from the working tree (rsync or cp), not `git archive`: `.gitattributes` export-ignores `tests/`, so an archive has no suite.

# CI

`.github/workflows/tests.yml` runs the suite on every branch push and pull request: PHP 8.4, 8.5 and 8.6 from packages.sury.org, on Ubuntu 24.04. On a push to `main` each job first looks for a successful run of the development branch at the same commit, and skips its own when there is one. No extension of ours is installed: the suite needs none.

# Related

* [hardware smoke](/runbooks/hardware-smoke.md)
