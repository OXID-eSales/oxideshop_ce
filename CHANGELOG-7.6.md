# Change Log for OXID eShop Community Edition Core Component

## v7.6.2 - Unreleased

### Changed
- Update phpmailer

## v7.6.1 - 2026-11-26

### Changed
- Update the shop version to 7.6.1

## v7.6.0 - 2026-10-06

### Added
- `oe:database:migrate` console command
- Doctrine migrations can be registered via the `oxid_esales.migration_path_provider` DI tag (`MigrationPathProviderInterface`)
- Storefront request rate limiter
  - Disabled by default; enable via the `oxid_esales.rate_limiter.storefront.enabled` DI parameter
  - Configure rules and exclusions via the other `oxid_esales.rate_limiter.storefront.*` parameters
  - `RateLimitExceededEvent`, dispatched when a request is blocked
  - `oe:rate-limiter:prune` console command deleting expired buckets, intended for cron
- Optional module `bootstrap-services.yaml`, loaded for every installed module regardless of activation state
- `SeoEncoderArticle::generateArticleCategoryUri()` method for generating an article's SEO URI for a specific category

### Changed
- Console commands return consistent exit codes on success (0) and failure (1)
- Default bcrypt password hashing cost was increased [#0007727](https://bugs.oxid-esales.com/view.php?id=7727)
- Remote address resolution now uses Symfony `Request::getClientIp()` — proxy headers are no longer trusted by default, configure trusted IPs via `oxid_esales.request.trusted_proxies` DI parameter
- Detect HTTPS behind SSL offloaders via forwarded headers from trusted proxies
- Optimize session login token verification

### Deprecated
- `Argon2IPasswordHashService`
- `ModuleActivateCommand::MESSAGE_MODULE_ACTIVATED`
- `ModuleActivateCommand::MESSAGE_MODULE_NOT_FOUND`
- `ModuleDeactivateCommand::MESSAGE_MODULE_DEACTIVATED`
- `ModuleDeactivateCommand::MESSAGE_MODULE_NOT_FOUND`
- `UtilsServer::getRemoteAddress()`
- `ViewConfig::getRemoteAddress()`
- `MigrationExecutorInterface`
- `MigrationExecutor`
- `Utilities::executeExternalDatabaseMigrationCommand()`
- `oxid-esales/oxideshop-doctrine-migration-wrapper` package and `oe-eshop-db_migrate` script, use `oe:database:migrate` instead
- `SeoEncoderArticle::createArticleCategoryUri()`, use `generateArticleCategoryUri()` instead
- The backwards-compatibility autoloader for legacy class names (e.g. `oxarticle`, `oxorder`)
  - `BaseModel::getClassName()` and `BaseModel::$_sClassName`
  - `UtilsObject::getClassAliasName()`
  - `Registry::getStorageKey()`
  - `BasicContextInterface::getBackwardsCompatibilityClassMap()`
- `OXURL` user field from the storefront via `UserUpdatableFields::getUpdatableFields()`
- Module `metadata.php` `events` (`onActivate` / `onDeactivate`), use a DI event subscriber instead
- `ProjectYamlImportServiceInterface::addImport()` / `removeImport()`

### Fixed
- Cascade delete now removes all related records when deleting a user by ID [#0007138](https://bugs.oxid-esales.com/view.php?id=7138)
- Case-sensitive column name handling in admin order article search [#0006025](https://bugs.oxid-esales.com/view.php?id=6025)
- Products already assigned to a category are no longer listed in "All available Products" in the category product assignment popup [#0007073](https://bugs.oxid-esales.com/view.php?id=7073)
- Endless redirect loop and wrong URL generation [#0007770](https://bugs.oxid-esales.com/view.php?id=7770)
- Admin login no longer emits a PHP warning when the request has no `Accept-Language` header [PR-999](https://github.com/OXID-eSales/oxideshop_ce/pull/999)
- Address selection validation in account and checkout
- `EditionDirectoriesLocator` calling the non-existent `ProjectDirectoriesLocator`

### Removed
