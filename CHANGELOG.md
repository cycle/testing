# Changelog

## [1.1.1](https://github.com/cycle/testing/compare/1.1.0...1.1.1) (2026-12-30)


### Bug Fixes

* **docker:** keep the data of Postgres 18+ images in memory too ([34dc7d3](https://github.com/cycle/testing/commit/34dc7d3f52a8e2ba5b39574d7ee3f1e66c0fce59))


### Performance Improvements

* **docker:** keep the SQL Server data in memory ([#46](https://github.com/cycle/testing/issues/46)) ([34dc7d3](https://github.com/cycle/testing/commit/34dc7d3f52a8e2ba5b39574d7ee3f1e66c0fce59))

## [1.1.0](https://github.com/cycle/testing/compare/1.0.0...1.1.0) (2026-12-27)


### Features

* **database:** add the Firebird driver ([#43](https://github.com/cycle/testing/issues/43)) ([b284b4f](https://github.com/cycle/testing/commit/b284b4f4ad7277172eceb6ffd101bd54952c6761))

## [1.0.0](https://github.com/cycle/testing/compare/0.1.3...1.0.0) (2026-12-24)


### Features

* **database:** add the MariaDB driver ([#42](https://github.com/cycle/testing/issues/42)) ([2975e4b](https://github.com/cycle/testing/commit/2975e4b4a1e7b38687d896e55bb9ce869c9137c1))
* **database:** add the Oracle driver ([#31](https://github.com/cycle/testing/issues/31)) ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* **database:** render queries as cards and driver notices as debug ([#41](https://github.com/cycle/testing/issues/41)) ([95868a6](https://github.com/cycle/testing/commit/95868a6ab1c8f6035ffda2249bd6ae1260d7980b))


### Bug Fixes

* count queries that finish within one clock tick ([#40](https://github.com/cycle/testing/issues/40)) ([8e6996e](https://github.com/cycle/testing/commit/8e6996e68d4372fd9b3eef8d96dd400803f2e8e9))
* **database:** leave Oracle dictionary queries out of the read count, and count MERGE as a write ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* **database:** reset the Oracle primary-key cache of variant drivers after a purge ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* **database:** skip the Oracle suites when cycle/database has no Oracle driver ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* **docker:** start the Oracle service only when it is named, and report healthy once its app user can log in ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* **orm:** accept an object target in ClassList::getClasses() ([#38](https://github.com/cycle/testing/issues/38)) ([622277e](https://github.com/cycle/testing/commit/622277eddc7fc3276a9c8f26ac286bdea9ae4f2b))
* pass the variable by reference in `TestPDOStatement::bindParam()` and `bindColumn()` ([#39](https://github.com/cycle/testing/issues/39)) ([0c22e35](https://github.com/cycle/testing/commit/0c22e358c122aa56e953aeb84dd0f40e3274448c))


### Documentation

* describe the opt-in Oracle driver ([2c98f50](https://github.com/cycle/testing/commit/2c98f502bd804f9e9443b5c433e0e6db1f12f5b3))
* recommend llm/skills for the cycle-testing skill ([#32](https://github.com/cycle/testing/issues/32)) ([8d8b306](https://github.com/cycle/testing/commit/8d8b30628d35c52797285a53a614edb69b10bca4))


### Code Refactoring

* analyse with Psalm at error level 1 ([#36](https://github.com/cycle/testing/issues/36)) ([f373795](https://github.com/cycle/testing/commit/f373795d6c3c195683b3abbacd7f4e8801391722))


### Miscellaneous

* release 1.0.0 ([ae1e7b1](https://github.com/cycle/testing/commit/ae1e7b19e580f746cb7d20cf05fdac8f1e919ecd))

## [0.1.3](https://github.com/cycle/testing/compare/0.1.2...0.1.3) (2026-12-21)


### Features

* **orm:** skip readonly fields in the heap integrity check ([#28](https://github.com/cycle/testing/issues/28)) ([66294e8](https://github.com/cycle/testing/commit/66294e84d553aa971a6340a8da7f51e4e5cce762))

## [0.1.2](https://github.com/cycle/testing/compare/0.1.1...0.1.2) (2026-11-20)


### Documentation

* add the mutation testing badge ([38868d1](https://github.com/cycle/testing/commit/38868d1a5b3ac874a47d396bbc60b009f79b82d3))

## [0.1.1](https://github.com/cycle/testing/compare/0.1.0...0.1.1) (2026-11-20)


### Features

* add the cycle-testing new-case generator with built-in case templates ([#12](https://github.com/cycle/testing/issues/12)) ([da71062](https://github.com/cycle/testing/commit/da71062b4db350ba41ed9dd633c10c735a2a7e75))


### Documentation

* document the generator, its options and templates ([da71062](https://github.com/cycle/testing/commit/da71062b4db350ba41ed9dd633c10c735a2a7e75))

## 0.1.0 (2026-11-20)


### Features

* add Config builder for testo.php ([6b3ffef](https://github.com/cycle/testing/commit/6b3ffefe5d76e54626fbf751d421093050490f48))
* add database layer with driver suites, isolation and mocks ([9fd981c](https://github.com/cycle/testing/commit/9fd981c83af9a65da84f85cc295a2fe7b03d36b6))
* add ORM layer with per-test ORM and heap integrity check ([b064536](https://github.com/cycle/testing/commit/b064536a188a3ab6882c685e38c7514060890eb8))
* add orm-style query counters to DatabaseTestCase ([ee2e632](https://github.com/cycle/testing/commit/ee2e632718cdd86540b1452bb4b43e58f5be82bc))
* add shared docker compose setup for test databases ([559663e](https://github.com/cycle/testing/commit/559663e03460ab19c60cedf41ca397edc6f4f0ca))
* add SimpleContainer, a PSR-11 container for tests ([db09688](https://github.com/cycle/testing/commit/db096880bdea688f0e9dafbefa65f6051d7dbd62))
* count a passed heap check as an assertion ([bf14605](https://github.com/cycle/testing/commit/bf14605d8108b55d379bf7eef0b86c91378f9988))
* split per-driver suites into Feature, Acceptance and Regression ([33db3a0](https://github.com/cycle/testing/commit/33db3a0c13abfffc13f85ac69de86a715fbb0625))


### Bug Fixes

* let Config build for repos without test folders ([7b66c02](https://github.com/cycle/testing/commit/7b66c02a08c37dd8b8260f2e257dcb2c6537fd17))
* name pooled drivers after their connection ([#7](https://github.com/cycle/testing/issues/7)) ([db09688](https://github.com/cycle/testing/commit/db096880bdea688f0e9dafbefa65f6051d7dbd62))
* skip uninitialized typed properties in the heap check ([077d06e](https://github.com/cycle/testing/commit/077d06e905d0ab4b556f245ea9487125c05b186c))


### Performance Improvements

* drop test tables without introspecting them ([aa5efd5](https://github.com/cycle/testing/commit/aa5efd5e373ec78a6955402a58722fbae4202cdc))


### Documentation

* add README and AGENTS.md ([fcddafc](https://github.com/cycle/testing/commit/fcddafcb624d68e76f352b8e365203c614a330c1))
* add the Cycle header, badges and installation block to README ([#6](https://github.com/cycle/testing/issues/6)) ([ae20352](https://github.com/cycle/testing/commit/ae20352f2b9cbb39e6899d4f9dc5566264eac82b))
* ship the cycle-testing agent skill ([38181d3](https://github.com/cycle/testing/commit/38181d329cbbf40728efd6f62f54c0dfb9b0cfe5))


### Dependencies

* **composer:** add buggregator/trap dependency and add `dev` keyword ([cc849dd](https://github.com/cycle/testing/commit/cc849dd63398f190f1a90286bf79badb1d2b5af0))


### Code Refactoring

* drop DB_DEBUG in favour of the query.sql channel ([#9](https://github.com/cycle/testing/issues/9)) ([0599881](https://github.com/cycle/testing/commit/05998816bce97be0bbb0b57887ed260956bb0524))
