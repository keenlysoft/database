# Changelog

All notable changes to this project will be documented in this file.

## [Unreleased]

## [1.28.1] - 2026-12-12

### Fixed

- Bind array values for reads, writes and IN lists, including repeated columns and overlapping SET and WHERE keys.
- Execute inserts with the supplied data and preserve atomic arithmetic in `UpdateCounter()`.
- Reset query state between reads and apply sorting and pagination after filters. Support the documented array field list in `find()`.
- Validate field names, comparison operators and pagination values. Escape literal LIKE wildcards.
- Cover CRUD, counters and query chaining in a PDO SQLite regression suite.

### Upgrade notes

- Use simple column names for sorting and grouping. Invalid builder arguments and empty write conditions now raise `InvalidArgumentException`.
- Array update values are data, including when requesting a row count. Use `UpdateCounter()` for increments. Keep raw SQL strings limited to trusted code.

## [1.28.0] - 2026-06-01

### Added

- Add PHP 7.4 and PHP 8.x CI validation.
- Add a dependency-free smoke test for SQL generation and model array access.
- Add open source maintenance files and Dependabot configuration.

### Changed

- Update Composer metadata and declare support for PHP 7.4 through PHP 8.x.
- Avoid Redis authentication when no password is configured.
- Raise a runtime exception when a PDO connection cannot be established.

### Fixed

- Prevent repeated update SQL generation from accumulating stale fields.
- Fix non-prepared update SQL field detection.
- Fix model `ArrayAccess` reads and unsets.
- Avoid exposing SQL text when a PDO query fails.

[Unreleased]: https://github.com/keenlysoft/database/compare/1.28.1...master
[1.28.1]: https://github.com/keenlysoft/database/compare/1.28.0...1.28.1
[1.28.0]: https://github.com/keenlysoft/database/compare/1.27...1.28.0
