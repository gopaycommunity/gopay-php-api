# GoPay's PHP SDK for Payments REST API

[![License](https://poser.pugx.org/gopay/payments-sdk-php/license)](https://packagist.org/packages/gopay/payments-sdk-php)
[![Latest Stable Version](https://poser.pugx.org/gopay/payments-sdk-php/v/stable)](https://packagist.org/packages/gopay/payments-sdk-php)
[![Total Downloads](https://poser.pugx.org/gopay/payments-sdk-php/downloads)](https://packagist.org/packages/gopay/payments-sdk-php)
[![Monthly Downloads](https://poser.pugx.org/gopay/payments-sdk-php/d/monthly)](https://packagist.org/packages/gopay/payments-sdk-php)
[![PHPStan](https://img.shields.io/badge/PHPStan-level%208-brightgreen.svg?style=flat)](phpstan.neon.dist)

## Requirements

- PHP >= 8.1
- extension `json` (always enabled since PHP 8.0)
- extension `curl` recommended: Guzzle uses it by default, without it Guzzle falls back to PHP streams (requires `allow_url_fopen`)
- [`guzzlehttp/guzzle`](https://github.com/guzzle/guzzle) 7 (>= 7.7) or 8 (and its dependencies, e.g. `guzzlehttp/psr7`), used for all HTTP communication

Composer installs Guzzle automatically. If you don't use Composer, you have to install Guzzle
and its dependencies yourself and register their autoloading together with the SDK.

## Installation

The simplest way to install SDK is to use [Composer](https://getcomposer.org/doc/00-intro.md):

```bash
composer require gopay/payments-sdk-php
```

## Basic usage

```php
// minimal configuration
$gopay = GoPay\Api::payments([
    'goid' => 'my goid',
    'clientId' => 'my id',
    'clientSecret' => 'my secret',
    'gatewayUrl' => 'gateway url'
]);

// full configuration
$gopay = GoPay\Api::payments([
    'goid' => 'my goid',
    'clientId' => 'my id',
    'clientSecret' => 'my secret',
    'gatewayUrl' => 'gateway url',
    'scope' => GoPay\Definition\TokenScope::ALL,
    'language' => GoPay\Definition\Language::CZECH,
    'timeout' => 30
]);

// configuration object instead of an array
$config = new GoPay\Config('my id', 'my secret', 'my goid', 'gateway url');
$config->language = GoPay\Definition\Language::CZECH;
$gopay = GoPay\Api::payments($config);
```

### Configuration

#### Required fields

Required field | Data type | Documentation |
-------------- | --------- | ----------- |
`goid` | string | default GoPay account used in `createPayment` if `target` is not specified
`clientId` | string | <https://doc.gopay.com/#access-token> |
`clientSecret` | string | <https://doc.gopay.com/#access-token> |
`gatewayUrl` | string | [test or production environment?](https://help.gopay.com/en/s/uY) |

#### Optional fields

Optional field | Data type | Default value | Documentation |
-------------- | --------- | ------------- | ------------- |
`scope` | string | [`GoPay\Definition\TokenScope::ALL`](src/Definition/TokenScope.php) | <https://doc.gopay.com/#access-token> |
`language` | string | [`GoPay\Definition\Language::ENGLISH`](src/Definition/Language.php) | language used in `createPayment` if `lang` is not specified + used for [localization of errors](https://doc.gopay.com/#errors)
`timeout` | int | 30 | Browser timeout in seconds |
`customUserAgent` | string | `GoPay PHP <SDK version>` | `User-Agent` header of API requests |

### Available methods

API | SDK method |
--- | ---------- |
[Create a payment](https://doc.gopay.com#payment-creation) | `$gopay->createPayment(array $payment)` |
[Get status of a payment](https://doc.gopay.com#payment-inquiry) | `$gopay->getStatus($id)` |
[Get QR payment of a payment](https://doc.gopay.com) | `$gopay->getQrPayment($id, $format = null)` (`png` or `svg`) |
[Refund a payment](https://doc.gopay.com#payment-refund) | `$gopay->refundPayment($id, $amount)` |
[Get history of refunds of a payment](https://doc.gopay.com) | `$gopay->getHistoryRefunds($id)` |
[Create a recurring payment](https://doc.gopay.com#creating-a-recurrence) | `$gopay->createRecurrence($id, array $payment)` |
[Cancel a recurring payment](https://doc.gopay.com#void-a-recurring-payment) | `$gopay->voidRecurrence($id)` |
[Capture a preauthorized payment](https://doc.gopay.com#capturing-a-preauthorized-payment) | `$gopay->captureAuthorization($id)` |
[Capture a preauthorized payment partially](https://doc.gopay.com#partially-capturing-a-preauthorized-payment) | `$gopay->captureAuthorizationPartial($id, array $capturePayment)` |
[Void a preauthorized payment](https://doc.gopay.com#voiding-a-preauthorized-payment) | `$gopay->voidAuthorization($id)` |
[Get payment card details](https://doc.gopay.com#payment-card-inquiry) | `$gopay->getCardDetails($cardId)` |
[Delete a saved card](https://doc.gopay.com#payment-card-deletion) | `$gopay->deleteCard($cardId)` |
[Get allowed payment methods for a currency](https://doc.gopay.com#available-payment-methods-for-a-currency) | `$gopay->getPaymentInstruments($goid, $currency)` |
[Get all allowed payment methods](https://doc.gopay.com#all-available-payment-methods) | `$gopay->getPaymentInstrumentsAll($goid)` |
[Generate an account statement](https://doc.gopay.com#account-statement) | `$gopay->getAccountStatement(array $accountStatement)` |

### SDK response? Has my call succeed?

SDK returns wrapped API response. Every method returns
[`GoPay\Http\Response` object](src/Http/Response.php). Structure of `json/__toString`
should be same as in [documentation](https://doc.gopay.com/en).
SDK throws no exception. Please create an issue if you catch one.

```php
$response = $gopay->createPayment([/* define your payment  */]);
if ($response->hasSucceed()) {
    echo "hooray, API returned {$response}";
    return $response->json['gw_url']; // url for initiation of gateway
} else {
    // errors format: https://doc.gopay.com/en/?shell#http-result-codes
    echo "oops, API returned {$response->statusCode}: {$response}";
}

```

Method | Description |
------ | ---------- |
`$response->hasSucceed()` | checks if API returns status code lower than _400_ |
`$response->json` | decoded response, returned objects are converted into associative arrays, `null` if the body is not JSON |
`$response->statusCode` | HTTP status code, numeric string on success (e.g. `'200'`), int on error (e.g. `404`) – don't compare it strictly; `500` if the API could not be reached (timeout, DNS, TLS…), `rawBody` then contains the error message |
`$response->rawBody` | raw body from HTTP response |

### Are required fields and allowed values validated?

**No.** API [validates fields](https://doc.gopay.com/#errors) pretty extensively
so there is no need to duplicate validation in SDK. It would only introduce new type of error.
Or we would have to perfectly simulate API error messages. That's why SDK just calls API which
behavior is well documented in [doc.gopay.com](https://doc.gopay.com).

*****

## Advanced usage

### Initiation of the payment gateway

```php
// create payment and pass url to template 
$response = $gopay->createPayment([/* define your payment  */]);
if ($response->hasSucceed()) {
    $gatewayUrl = $response->json['gw_url'];
    $embedJs = $gopay->urlToEmbedJs();
    // render template
}
```

#### [Inline gateway](https://doc.gopay.com/#inline)

```php
<form action="<?= $gatewayUrl ?>" method="post" id="gopay-payment-button">
  <button name="pay" type="submit">Pay</button>
  <script type="text/javascript" src="<?= $embedJs ?>"></script>
</form>
```

#### [Redirect gateway](https://doc.gopay.com/#redirect)

```php
<form action="<?= $gatewayUrl ?>" method="post">
  <button name="pay" type="submit">Pay</button>
</form>
```

#### [Asynchronous initialization using JavaScript](/examples/js-initialization.md)

### Enums ([Code lists](https://doc.gopay.com/#ciselniky))

Instead of hardcoding bank codes string you can use predefined enums.
Check using enums in  [create-payment example](/examples/create-payment.php)

Type | Description |
---- | ----------- |
[Language](/src/Definition/Language.php) | Payment language, localization of error messages |
[Token scope](/src/Definition/TokenScope.php) | Authorization scope for [OAuth2](https://doc.gopay.com/#access-token) |
[Payment enums](/src/Definition/Payment) | Enums for creating payment |
[Response enums](/src/Definition/Response) | Result of creating payment, executing payment operations |
[ItemType enums](/src/Definition/Payment/PaymentItemType.php) | Type of an item |

### Framework integration

- [Symfony](/examples/symfony.md)

### Cache access token

Access token expires after 30 minutes so it's expensive to use new token for every request.
Unfortunately it's default behavior of [`GoPay\Token\InMemoryTokenCache`](src/Token/InMemoryTokenCache.php).
But you can implement your cache and store tokens in Memcache, Redis, files, ... It's up to you.

Your cache must implement [`GoPay\Token\TokenCache` interface](src/Token/TokenCache.php).
Be aware that there are two [scopes](https://doc.gopay.com/#scope) (`TokenScope`) and
SDK can be used for different clients (`clientId`, `gatewayUrl`). So `client` passed to
methods is unique identifier (`string`) that is built for current environment.
Below you can see example implementation of caching tokens in file:

```php
// register cache in optional service configuration
$gopay = GoPay\payments(
    [/* your config */],
    ['cache' => new PrimitiveFileCache()]
);
```

```php
<?php

use GoPay\Token\TokenCache;
use GoPay\Token\AccessToken;

class PrimitiveFileCache implements TokenCache
{
    public function setAccessToken($client, AccessToken $t)
    {
        file_put_contents(__DIR__ . "/{$client}", serialize($t));
    }

    public function getAccessToken($client)
    {
        $file = __DIR__ . "/{$client}";
        if (file_exists($file)) {
            return unserialize(file_get_contents($file));
        }
        return null; 
    }
}

```

### Log HTTP communication

You can log every request and response from communication with API. Check available loggers
below. Or you can implement your own logger,
just implement [`GoPay\Http\Log\Logger`](src/Http/Log/Logger.php) interface.
Loggers never receive credentials: the `Authorization` header value is masked (`Bearer ***`, `Basic ***`)
and so is `access_token` in the OAuth token response.

```php
// register logger in optional service configuration
$gopay = GoPay\payments(
    [/* your config */],
    ['logger' => new GoPay\Http\Log\PrintHttpRequest()]
);
```

Available logger | Description |
---------------- | ----------- |
[NullLogger](/src/Http/Log/NullLogger.php) | Default logger which does nothing |
[PrintHttpRequest](/src/Http/Log/PrintHttpRequest.php) | Prints method, URL and status code of every request to stdout, useful for debugging |

## Contributing

Contributions from others would be very much appreciated! Send
[pull request](https://github.com/gopaycommunity/gopay-php-api/pulls)/
[issue](https://github.com/gopaycommunity/gopay-php-api/issues). Thanks!

## Development

```bash
composer install              # installs dev tools into bin/ and the git pre-commit hook
composer test:unit            # offline unit tests
composer test:integration     # tests against the GoPay sandbox, need network access
composer test                 # all tests
composer test:coverage        # all tests + HTML report in build/coverage/html, needs pcov or Xdebug
composer phpstan              # static analysis (PHPStan level 8)
composer cs-check             # coding style check (PHP-CS-Fixer), `composer cs-fix` applies fixes
composer security-audit       # composer audit --locked
composer validate --strict
```

Set `GOPAY_TEST_DEBUG=1` to print API responses from integration tests (to STDERR).

The [CaptainHook](https://php.captainhook.info/) pre-commit hook runs PHP-CS-Fixer and PHPStan
on staged PHP files and `composer validate` when `composer.json` or `composer.lock` is staged.
Reinstall it with `bin/captainhook install -f`, bypass it with `git commit --no-verify`.
CI runs the same checks plus `composer security-audit`, unit tests on PHP 8.1–8.5 on Ubuntu and on PHP 8.1 on Windows and macOS,
and integration tests once (Ubuntu, PHP 8.4) together with the unit tests to measure code coverage.
`composer.lock` pins Guzzle 7, so a separate job upgrades to Guzzle 8 and runs PHPStan and unit tests on PHP 8.1.

### Docker

Only Docker with Compose (and `make`) is needed on the host. [compose.yaml](compose.yaml) has a service
for every supported PHP version (`php81`, `php82`, `php83`, `php84`, `php85`), each with Composer, git and pcov.
The project is mounted to `/app` and `vendor/` is shared by all versions (`config.platform.php` is 8.1).
The [Makefile](Makefile) drives it, `make` lists all targets:

```bash
make setup                    # first run: build + install + hooks, nothing else is needed on the host
make build                    # build images (containers run as the host user)
make install                  # composer install
make test-unit                # unit tests on PHP 8.1, other version: make test-unit PHP=8.5
make test-integration         # tests against the GoPay sandbox
make coverage                 # all tests + HTML report in build/coverage/html
make phpstan                  # also cs-check, cs-fix, validate, audit
make shell PHP=8.4            # bash in the container
make composer ARGS="outdated" # any composer command
make test-all                 # unit tests on PHP 8.1–8.5
make check                    # what CI runs: validate, audit, cs-check, phpstan, unit tests on 8.1–8.5
make check-integration        # + integration tests with coverage on PHP 8.4
make guzzle8                  # PHPStan + unit tests with Guzzle 8, composer.lock is restored afterwards
make hooks                    # pre-commit hook running in Docker, for hosts without PHP
```

Without make, call Compose directly, e.g. `docker compose run --rm php85 composer test:unit`.

## License

Copyright (c) 2015 GoPay.com. MIT Licensed,
see [LICENSE](/LICENSE) for details.
