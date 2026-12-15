# Changelog

## [Unreleased]

### Security

- `Account` keeps the plaintext API password, `Encryption` the raw AES key and `HttpRequest` its headers (Basic `Authorization`) in private `WeakMap` vaults instead of object properties. They, and `EmagApiClient`, redact credentials in `var_dump()`, `print_r()`, `var_export()`, Symfony VarDumper and `json_encode()`; `serialize()` throws `LogicException`. `$account->password` and `$request->headers` stay readable.
- `AwbService::createForWcOrder()` accepts the COD amount as `int|float|string` and refuses non-finite, non-positive or over-precise amounts (fractional forints, more than two decimals elsewhere) instead of rounding them.

### Changed

- `ext-openssl` is a declared Composer requirement; the integration suite fails on deprecations and notices.

## [0.9.0]

First public release of the WooCommerce connector for eMAG and Fashion Days.
