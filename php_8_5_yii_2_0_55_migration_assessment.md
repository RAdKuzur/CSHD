# PHP 8.5 & Yii 2.0.55 Migration Assessment

## Verdict

> **Do not migrate production in-place yet.** The project can move to **PHP 8.5 + Yii 2.0.55** without rewriting the application or leaving Yii 2, but several dependencies are currently incompatible or unsupported.

* **PHP:** PHP has no official LTS edition. For an LTS-like choice, use the latest **PHP 8.5.x** patch release: security support continues until **31 December 2029**. PHP 8.4 is supported until 2028, but enters security-only support at the end of 2026, so it is better as an intermediate step than the final target. See [PHP supported versions](https://www.php.net/supported-versions.php).
* **Yii Framework:** Yii 2.0.54 introduced PHP 8.5 support; **2.0.55** is the current release and includes security fix `CVE-2026-39850`. Upgrade directly from the locked `2.0.52` to `2.0.55`. See [Yii releases](https://github.com/yiisoft/yii2/releases).

---

## Current State

* `composer.json:17-18` declares `PHP >=7.4` and `Yii ~2.0.45`.
* `composer.lock:5448-5449` actually locks `Yii 2.0.52`.
* Your existing `~2.0.45` constraint already permits `2.0.55`, but changing it to `~2.0.55` is recommended to enforce the security-fixed version.
* This workstation runs **PHP 8.4.15**, not `7.4`. That does not establish which version production uses.
* Both Dockerfiles use **PHP 8.1**, which is end-of-life and no longer receives rebuilt Yii security images (`frontend/Dockerfile:1`, `backend/Dockerfile:1`).
* `docker-compose.yml:25-26` uses **MySQL 5.7**, which reached EOL in October 2023.

---

## Confirmed Migration Work

| Area | Finding | Required Action |
| :--- | :--- | :--- |
| **PhpSpreadsheet** | Locked at `1.29.10`; the maintainer explicitly says 1.x is not supported on PHP 8.5 | Move to a current supported `5.x` release and test every Excel import/export. [Maintainer explanation](https://github.com/PHPOffice/PhpSpreadsheet/issues/4890) |
| **Yandex Disk** | `arhitector/yandex:dev-master` requires Diactoros `^2.17`; locked Diactoros `2.17` only supports PHP through 8.1 | Replace or maintain/fork the SDK and move away from the Diactoros 2.x pin. Test upload, download, existence checks, and deletion through `common/services/general/files/YandexDiskContext.php` |
| **Test framework** | Codeception `4.2.2`, Yii module `1.1.5`, PHPUnit `9.5.28`; the Yii module is limited to PHP $\le 8.1$ | Upgrade to Codeception 5, `codeception/module-yii2` 2.x, and compatible current modules/PHPUnit |
| **SwiftMailer** | Abandoned since November 2021 and documented to support only through PHP 8.1 | Complete the migration to Symfony Mailer. [Official notice](https://swiftmailer.symfony.com/) |
| **Application types** | AST scan found **82 implicitly nullable parameters**, such as `string $value = null` | Change them to `?string $value = null`; these generate PHP 8.4+ deprecations |
| **PHP 8.5 deprecations** | `curl_close()` at `common/services/general/files/YandexDiskContext.php:81` and `:109` | Remove these calls; cURL handles are released automatically |
| **HTTP client** | Locked `yiisoft/yii2-httpclient 2.0.16` | Upgrade to at least `2.0.17`, which contains PHP 8.5 compatibility fixes |
| **Dependency stability** | Multiple `dev-master`, `@dev`, and `*` requirements in `composer.json:21-42` | Replace them with reviewed, bounded stable releases; do not ignore platform requirements |

> **Note on Mailers:** SwiftMailer is not just a Composer cleanup: certificate sending directly calls its API in `frontend/components/wizards/CertificateWizard.php:184-207`, while console mail is still configured with SwiftMailer in `console/config/main.php:44-55`. The web environments already use Symfony Mailer, so the project has a partial migration to complete. For the underlying mailer, **Symfony 7.4** is the actual LTS release, with security support through November 2029 ([Symfony 7.4 support](https://symfony.com/releases/7.4)).

---

## Security Issues to Handle Independently

* **Exposed Credentials:** `console/config/main.php:52` contains a tracked plaintext SMTP password. Rotate that credential and move replacement configuration into ignored `*-local.php` files or environment variables. Do not merely move the existing compromised value.
* **Immediate Framework Patch:** Update Yii to `2.0.55` for its security fix even before the PHP migration; it still supports PHP 7.4+.
* **Base Docker Images:** Replace the PHP 8.1 Docker images with maintained PHP 8.5 images. Official Yii images provide `8.5-apache` variants ([Yii2 Docker images](https://github.com/yiisoft/yii2-docker)).
* **Database Upgrade:** Plan a separate database migration from MySQL 5.7 to **MySQL 8.4 LTS**. Oracle documents 5.7 EOL and notes that direct $5.7 \rightarrow 8.4$ upgrades require an intermediate `8.0` step ([MySQL EOL notice](https://www.mysql.com/support/eol-notice.html), [8.4 upgrade note](https://dev.mysql.com/doc/relnotes/mysql/8.4/en/news-8-4-0.html)).
* **Ongoing Auditing:** Add recurring `composer audit` checks and prompt patch updates. A one-time migration cannot eliminate future security risk.

---

## Recommended Sequence

### 1. Secure the current installation
* Rotate the exposed SMTP credential.
* Upgrade Yii to `2.0.55`.
* Replace `dev-master`, `@dev`, and wildcard constraints with deliberate versions.

### 2. Resolve dependencies before changing PHP
* Replace/fork the Yandex SDK and remove the Diactoros 2.17 restriction.
* Upgrade PhpSpreadsheet and test its API changes.
* Finish SwiftMailer $\rightarrow$ Symfony Mailer migration.
* Upgrade the Codeception stack and Yii HTTP client.

### 3. Prepare PHP 8.5
* Set the root requirement to `"php": "~8.5.0"`.
* Build clean web and CLI environments with `cURL`, `mbstring`, `OpenSSL`, `intl`, `fileinfo`, `PDO MySQL`, `GD`/`Imagick`, and `ZIP` as required.
* Fix the 82 nullable signatures and the two `curl_close()` calls.
* Enable full deprecation logging in development/staging.

### 4. Verify the graph’s high-impact paths
* Training-group creation/editing and journal visits.
* Participant workflows and reports.
* Excel/CSV imports and exports.
* PDF/certificate generation and real email delivery.
* Local and Yandex file operations.
* Redis cache/sessions and RabbitMQ consumers/daemons.
* Authentication and all three access-control mechanisms.

### 5. Deploy through staging
* Run migrations against a database copy.
* Compare generated reports and documents with known-good output.
* Deploy with rollback available and monitor warnings/deprecations, not only fatal errors.

---

## Verification Commands

Typical verification commands after the dependency corrections:

```bash
composer validate --strict
composer why-not php 8.5
composer update --with-all-dependencies
composer check-platform-reqs
composer audit
php requirements.php
php vendor/bin/codecept run unit
php vendor/bin/codecept run functional
```

> **Warning:** Do **not** use `--ignore-platform-reqs` to force this migration.

---

## What Was Verified

* **993 tracked PHP files** passed syntax linting under PHP 8.4.15.
* A targeted scan found no common removed constructs such as `each()`, `create_function()`, or curly-brace offsets.
* The standard unit-test command could not run: this CLI has no loaded `php.ini` and lacks `cURL`, `mbstring`, and other extensions. It also emitted deprecations from the old test stack.
* Only five test classes exist, several using mocks; they are insufficient to certify this migration.
* No project files were changed.

---

## Summary

Migration is feasible, **Yii 2.0.55** is the correct framework target, and **PHP 8.5** is the appropriate security-focused target—but the current project is **not yet production-safe** to switch.