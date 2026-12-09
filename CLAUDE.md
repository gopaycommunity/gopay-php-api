# CLAUDE.md

## Project

`gopay/payments-sdk-php` — a thin PHP (>= 8.1) SDK over the GoPay Payments REST API (https://doc.gopay.com). Uses Guzzle 7. Published on Packagist; the SDK version lives in `GoPay::VERSION` in [src/GoPay.php](src/GoPay.php) and is sent in the default `User-Agent`.

## Commands

```bash
composer install                                   # composer bin-dir is ./bin, so tools land in bin/
composer test                                      # run all tests (bin/phpunit, uses phpunit.xml.dist)
composer test:unit                                 # offline unit tests (CI: PHP 8.1–8.5 on Ubuntu, PHP 8.1 on Windows and macOS)
composer test:integration                          # sandbox tests (CI runs them once, Ubuntu + PHP 8.4, locked Guzzle 7; a Guzzle 8 job on PHP 8.1 runs PHPStan, unit tests and the integration tests that create no payment: RefundTest, LoggerRedactionTest)
composer update guzzlehttp/guzzle:^8.0 -W          # test against Guzzle 8 locally (lock pins Guzzle 7, revert with git checkout composer.lock && composer install)
composer test:coverage                             # all tests + HTML report in build/coverage/html, needs pcov or Xdebug (XDEBUG_MODE=coverage)
GOPAY_TEST_DEBUG=1 composer test:integration       # print API responses from integration tests (TestUtils::debug, to STDERR)
bin/phpunit tests/integration/RefundTest.php       # single test file
bin/phpunit --filter testRefundPayment             # single test method
composer validate --strict                         # CI also runs this
composer security-audit                            # security audit of locked dependencies (composer audit --locked), CI runs it as a separate job (not in the git hook)
composer phpstan                                   # PHPStan on src + tests (config phpstan.neon.dist, level 8), CI also runs this
composer cs-check                                  # PHP-CS-Fixer dry run with diff (config .php-cs-fixer.dist.php), CI also runs this
composer cs-fix                                    # apply coding style fixes
bin/captainhook install -f                         # (re)install git hooks; normally done automatically by composer install
make setup                                         # Docker dev environment, first run: build images, composer install, pre-commit hook in Docker
make help                                          # lists Docker targets (make test-unit PHP=8.5, make shell, ...)
make check                                         # all CI checks in Docker (validate, audit, cs, phpstan, unit tests on 8.1–8.5); check-integration, guzzle8
```

Docker ([compose.yaml](compose.yaml), [docker/Dockerfile](docker/Dockerfile)) is for development only: one image per supported PHP version (base `php:X-cli-trixie`, pinned Debian on purpose: an old cached `-cli` tag broke `apt-get`), Composer, git, pcov (off unless `PCOV_ENABLED=1`). Services `php81` … `php85`, driven by the [Makefile](Makefile) (`PHP=8.x` picks the version). Containers run as the host user (Makefile exports `UID`/`GID`, compose defaults to 1000) so files in the mounted `/app` are not root-owned; `vendor/` is shared by all versions thanks to `config.platform.php`. When a new PHP version is supported, add a service to `compose.yaml` and the version to `PHP_VERSIONS` in the Makefile.

Git hooks are managed by CaptainHook ([captainhook.json](captainhook.json)), installed into `.git/hooks` by the `captainhook/hook-installer` Composer plugin. The `pre-commit` hook runs on staged files only: PHP-CS-Fixer dry run and PHPStan on staged `*.php`, `composer validate --strict` when `composer.json`/`composer.lock` is staged. Tests are intentionally not in the hook (integration tests need network and are slow). Tools are invoked as `php bin/...`, so `php` in `PATH` must be >= 8.1. Bypass with `git commit --no-verify`.

PHPStan rules for this repo: public API (public/protected methods, public properties, interfaces) is typed **only via PHPDoc** to keep BC; native types only on private members. Legacy unreachable code is ignored inline with `@phpstan-ignore <identifier>` plus a reason, no baseline. The Jenkins script [bin/jenkins.sh](bin/jenkins.sh) runs `phpqa` if available. `phpunit.xml.dist` is used by CI and makes deprecations, warnings and risky tests (including any test printing to stdout, `beStrictAboutOutputDuringTests`) fail the run (PHPUnit 10, `failOnDeprecation`/`failOnNotice`/`failOnWarning`/`failOnRisky`; these are set only in the XML, so don't run CI with `--no-configuration`). Coverage (filter `src` + `factory.php`) is measured in the CI integration job with pcov over both suites; the Clover report is uploaded as the `coverage` artifact and the text summary goes to the job summary. Without a coverage driver PHPUnit only warns and writes no report.

### Tests

Two suites, test classes are autoloaded via PSR-4 (`autoload-dev`):

- `tests/unit/` (`GoPay\Tests\Unit`) – offline. [RecordingBrowser](tests/unit/RecordingBrowser.php) replaces `JsonBrowser`: it records sent `Request`s and returns queued `Response`s, so `GoPay`, `OAuth2`, `CachedOAuth` and `Payments` are tested without network. `JsonBrowser` creates its Guzzle client internally, so only its transport error path is unit-tested. A new endpoint in `Payments` belongs to `PaymentsTest::provideEndpoints()`.
- `tests/integration/` (`GoPay\Tests\Integration`) – against `https://gw.sandbox.gopay.com/api`, need network access. Test classes extend [IntegrationTestCase](tests/integration/IntegrationTestCase.php) (`$this->gopay` client, `createPayments()` to switch the account) and check responses with its assertions: `assertSucceeded()` (returns decoded JSON), `assertApiError($response, $status, $errorName)`, `assertStatusCode()` (status is a numeric string on success, int on error) and `assertPaymentCreated()` (CREATED payment matching the sent one, default target goid from the config). Sandbox credentials are hardcoded in [tests/integration/TestUtils.php](tests/integration/TestUtils.php) (`TestUtils::setup()` builds a `Payments` instance; there is a separate EET account). Many tests require IDs of existing sandbox payments/cards (test files note that a method only runs if its name has the `test` prefix). `QrPaymentTest.php.disabled` is disabled on purpose, tests that no longer work against the sandbox are skipped via `markTestSkipped` with a reason. Tests use PHPUnit asserts only. Debug output goes through `TestUtils::debug()`, never `echo`/`print_r`: it prints only with `GOPAY_TEST_DEBUG` set and writes to STDERR, so it is not captured by PHPUnit and does not make tests risky.

## Architecture

Object graph is wired in [factory.php](factory.php) (autoloaded as a file), via `GoPay\payments($config, $services)` / `GoPay\Api::payments(...)`:

```
Payments  (public API: createPayment, getStatus, refundPayment, ...)
 ├─ GoPay          – builds URL/headers, encodes body, delegates to JsonBrowser
 │   └─ JsonBrowser – Guzzle wrapper; ALWAYS returns Http\Response, never throws
 └─ CachedOAuth (Auth) – wraps OAuth2 + TokenCache (default InMemoryTokenCache)
```

Key behaviors spread across files:

- **Adding an endpoint** = one method in [src/Payments.php](src/Payments.php) calling `$this->get/post/delete($path, ...)`. Those helpers obtain a token via `$this->auth->authorize()`; if token acquisition failed they return the OAuth error `Response` instead of calling the endpoint.
- **Content type matters per endpoint**: `GoPay::FORM` (urlencoded via `http_build_query`) vs `GoPay::JSON`. Simple actions (refund by amount, capture, void) use FORM; payloads use JSON. JSON is encoded with `JSON_UNESCAPED_UNICODE` deliberately — escaped `\uXXXX` sequences trigger the gateway WAF (403). Don't remove it.
- **No exceptions, no validation**: by design the SDK does not validate input (the API does) and `JsonBrowser` converts all errors (Guzzle `ClientException` → API status/body; anything else → status 500 with the message as body). Callers check `Response::hasSucceed()` (status < 400), `->json`, `->statusCode` (numeric string on success, int on error).
- **URL handling**: `gatewayUrl` may or may not end with `/api`; `GoPay::buildUrl` appends it if missing, `buildEmbedUrl` strips it.
- **Config**: accepts either an array or a [src/Config.php](src/Config.php) object; `Config::parseUserConfig` normalizes to an array and applies defaults (`scope`, `language`, `timeout`). Language CZECH/SLOVAK maps to `Accept-Language: cs-CZ`, everything else `en-US`. Optional `customUserAgent` overrides the User-Agent (array key or `Config::$customUserAgent`).
- **Token cache key** is `clientId-gatewayUrl-scope` (`OAuth2::getClient`). Custom caches implement `Token\TokenCache`; custom loggers implement `Http\Log\Logger` (passed as `$services['cache']` / `$services['logger']`).
- **Logger never sees credentials**: `JsonBrowser::logCommunication` passes the logger redacted copies (`Authorization` value → `Bearer ***` / `Basic ***`, `access_token` in the response → `***`); the sent request and returned response stay untouched. Every new log call in `JsonBrowser` must go through it.
- **Enums** in [src/Definition/](src/Definition/) are plain classes with string constants mirroring GoPay code lists (payment instruments, swift codes, currencies, statuses, etc.).
- Legacy/deprecated: EET methods, `refundPayment` with an array (delegates to `refundPaymentEET`), and `paymentsSupercash()` in `factory.php` (references a `PaymentsSupercash` class that no longer exists).
