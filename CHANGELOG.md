
# Changelog

## Unreleased

- Added Docker development environment (`compose.yaml`, `docker/Dockerfile`): a service per supported PHP version (8.1–8.5) with Composer and pcov, `Makefile` drives it (`make help`, `make check` runs all CI checks locally) (development only, nothing changes for SDK users)
- Fixed `customUserAgent` being ignored with a `GoPay\Config` object: `Config::toArray()` and `Config::fromArray()` now include it (`toArray()` returns the `customUserAgent` key, `null` when not set)
- README updated to match the SDK: `getQrPayment()`, `getHistoryRefunds()`, `customUserAgent` option and `GoPay\Config` usage documented, fixed invalid gateway initiation example, removed the non-existent `VatRate` enum and the dead VersionEye badge
- Added `composer security-audit` script (`composer audit --locked`), used by the CI security audit job
- Removed an outdated internal comment from `Payments`
- Logger no longer receives credentials: `JsonBrowser` passes `Logger::logHttpCommunication()` a copy of the request with the `Authorization` header value masked (`Bearer ***`, `Basic ***`, so neither the access token nor the client secret leaks) and a copy of the OAuth token response with `access_token` masked; the sent request and the returned response are unchanged
- Added support for Guzzle 8 (`guzzlehttp/guzzle` `^7.7.0 || ^8.0`); fixed `JsonBrowser` for it: HTTP 4xx responses no longer crash on the removed `ClientException::hasResponse()`, a body that failed JSON encoding is sent empty again instead of a status 500 response
- CI job checking the SDK against Guzzle 8 (PHPStan and unit tests on PHP 8.1), `composer.lock` keeps Guzzle 7
- Added PHPStan static analysis (level 8) for SDK sources and tests, run in CI
- Public API typed via PHPDoc only, public signatures are unchanged
- Fixed PHPDoc of `Request::$method` and `Response::$statusCode` to match actual values (no runtime change)
- Added PHP-CS-Fixer (PER-CS 3.0 with PHP 8.1 migration rules), `composer cs-check` and `composer cs-fix` scripts, coding style checked in CI
- Applied coding style to SDK sources, tests and examples (formatting only)
- Composer platform pinned to PHP 8.1, the minimum supported version
- Added CaptainHook pre-commit hook (PHP-CS-Fixer and PHPStan on staged files, `composer validate` on `composer.json` change), installed automatically on `composer install` (`captainhook/captainhook` package, not the PHAR, so no GnuPG is needed, e.g. on Windows)
- CI tests also on PHP 8.3, 8.4 and 8.5, `actions/checkout` bumped to v7
- CI runs `composer validate`, coding style and PHPStan once in a single code quality job, the PHP matrix runs tests only
- Added CLAUDE.md
- Fixed broken tests
- Removed unused `phpspec/prophecy`, `phpspec/prophecy-phpunit` and `hamcrest/hamcrest-php` dev dependencies
- Account statement test uses last month instead of a hardcoded date range
- Removed unused `GivenGoPay` test helper, disabled tests are reported as skipped instead of being commented out or misnamed
- Fixed invalid `phpunit.xml.dist` (removed `syntaxCheck` and the non-existent unit test suite), CI runs PHPUnit with it, so deprecations, warnings and risky tests fail the build
- Tests split into `unit` (offline) and `integration` (sandbox) suites, test classes autoloaded via PSR-4 (`GoPay\Tests\Unit`, `GoPay\Tests\Integration`) instead of `require_once`
- Added unit tests for `GoPay`, `Config`, `OAuth2`, `CachedOAuth`, `Payments` (all endpoints, OAuth error handling), `JsonBrowser` transport errors, the `payments()` factory and JSON encoding of special characters
- CI runs unit tests on Ubuntu with PHP 8.1–8.5 and on Windows and macOS with PHP 8.1 (the OS matrix was previously ignored), integration tests (GoPay sandbox) only once in a separate job
- Code coverage measured with pcov in the CI integration job (Clover report as the `coverage` artifact, summary in the job summary)
- Added `composer test`, `test:unit`, `test:integration` and `test:coverage` scripts
- Removed stale `composer.bak` (lock file backup from 2020)
- Integration tests print API responses only with the `GOPAY_TEST_DEBUG` environment variable set (to STDERR), tests printing to stdout fail as risky
- Stronger assertions in integration tests (status code, error name, response content matching the request) via a shared `IntegrationTestCase`; `testNextOnDemandEET` no longer passes when the API returns an error
- CI runs `composer audit` (security audit of locked dependencies)
- Upgraded `phpunit/phpunit` from 9.6.33 to 10.5.67 (`phpunit.xml.dist` migrated, deprecations and notices still fail the run)
- Updated dev dependencies (PHPStan, PHP-CS-Fixer, CaptainHook)
- README: fixed `hasSucceed()` and `statusCode` description, Guzzle mentioned as a required dependency, added Development section

## 1.11.1

- Fixed JSON encoding of non-ASCII characters (e.g. Bulgarian item names)
- `QrPaymentTest` disabled
- Bumped `phpunit/phpunit` from 9.3.7 to 9.6.33

## 1.11.0

- Added QR payment feature

## 1.10.4

- Added bank swifts `REVOLUT_LT`, `BANK365_SK`

## 1.10.3

- Added bank swift `PTBNCZPP`

## 1.10.2

- Added QR payment swift

## 1.10.1

- Added default `User-Agent` with SDK version

## 1.10.0

- Added `Config` object

## 1.9.0

- Added BNPL payment method
- Added BNPL types constants

## 1.8.0

- Added history of refunds
- Fixed broken tests

## v1.7.3

- Fixed #60

## v1.7.2

- Fixed #52, #58, #59

## v1.7.1

- Removed `isProductionMode`
- Dropped PHP 8.0 support
- Added support for DELETE requests
- Added Card ID support, improved tests
- Added new statement formats
- Updated composer dependencies
- Updated README

## v1.7.0

- Same as v1.6.2

## v1.6.2

- Fixed building URLs for various `gatewayUrl` values
- Updated SWIFT enum

## v1.6.1

- Fixed typo in languages

## v1.6.0

- Removed `HRK` currency, updated languages

## v1.5.7

- Added `_5050` substate

## v1.5.6

- Added `_5049` substate
- Bumped `guzzlehttp/guzzle` from 7.3.0 to 7.4.5

## v1.5.5

- Removed `ERA` bank swift

## v1.5.4

- Added `UK` language constant

## v1.5.3

- `Response::$json` type changed to array
- Dependency update (`guzzlehttp/psr7` 2.2.1)

## v1.5.2

- Fixed missing `$this`

## v1.5.1

- Added `CLICK_TO_PAY` payment instrument

## v1.5.0

- Fixed #44
- Fixed typo in VUB swift constant
- Removed outdated tests
- Updated dependencies

## v1.4.7

- Fix for PHP 8.1
- Changed URL generation
- Examples no longer use deprecated `isProductionMode`
- Modern JS in `js-init` example

## v1.4.6

- Added `_5048` substate

## v1.4.5

- `isProductionMode` is now deprecated and will be removed
- `gatewayUrl` parameter is preferred way to set gateway url
- `Supercash` payment method is no longer supported by the payment gateways, relevant code marked as deprecated

## v1.4.4

- Dropped support for Guzzle 5 depedency
- Added Guzzle 7 support

## v1.4.3

- `isProductionMode` may now take anything that can be resolved as a boolean via filter_var ("yes", "true", true ...)  

## v1.2.0

- Added [EET](https://help.gopay.com/cs/tema/propojeni-do-eet/jak-bude-fungovat-napojeni-gopay-do-eet) Support

## v1.1.1

- Fix `GoPay\Definition\Payment\BankSwiftCode::KOMERCNI_BANKA`
- Composer `autoload-dev`
- Update badges in readme (#2)

## v1.1.0

- Add travis-ci
- Simplified token caching, based on [python-sdk](https://github.com/gopaycommunity/gopay-python-api/)
  - `TokenCache` handles only set/get token, no `isExpired` method
  - `$client` is passed as first argument instead of `setClient` method
  - `getAccessToken` can return null if token does not exist

### Before

```php
<?php

use GoPay\Token\TokenCache;
use GoPay\Token\AccessToken;

class PrimitiveFileCache extends TokenCache
{
    private $file;

    public function setClient($client)
    {
        $this->file = __DIR__ . "/{$client}";
    }

    public function setAccessToken(AccessToken $t)
    {
        file_put_contents($this->file, serialize($t);
    }

    public function getAccessToken()
    {
        if (file_exists($this->file)) {
            return unserialize(file_get_contents($this->file));
        }
        return $this->getExpiredToken(); 
    }
}
```

### After

```php
<?php

use GoPay\Token\TokenCache;
use GoPay\Token\AccessToken;

class PrimitiveFileCache implements TokenCache
{
    private $file;

    private function setClient($client)
    {
        $this->file = __DIR__ . "/{$client}";
    }

    public function setAccessToken($client, AccessToken $t)
    {
        $this->setClient($client);
        file_put_contents($this->file, serialize($t);
    }

    public function getAccessToken($client)
    {
        $this->setClient($client);
        if (file_exists($this->file)) {
            return unserialize(file_get_contents($this->file));
        }
        return null;
    }
}
```

## v1.0.1

- Add phpunit's bootstrap (#1)

## v1.0.0

- Call every API method without validation
- Cache access token
- Log HTTP communication
