# Change Log for OXID eShop Community Edition Core Component

## v7.7.0 - Unreleased

### Added
- PHPUnit v13 support
- Community and project migrations are registered as tagged `oxid_esales.migration_path_provider` services (`CommunityEditionMigrationPathProvider`, `ProjectMigrationPathProvider`)
- `MigrationsNotFoundException`
- `--force` option for `oe:theme:activate` to activate an already active theme again

### Changed
- `MigrationExecutor` no longer uses `oxid-esales/oxideshop-doctrine-migration-wrapper` internally
- `Utilities::createMigrations()` throws a `LogicException`

### Deprecated
- `Utilities::createMigrations()`
- Theme configuration classes and methods
  - `Theme` and `SettingsHandler`
  - `ThemeConfiguration::saveConfVars()`, `ThemeConfiguration::$_sTheme` and `ThemeMain::themeInConfigFile()`
  - `Config::isThemeOption()`, `Config::$_aThemeConfigParams` and `Config::OXMODULE_THEME_PREFIX`
  - `ViewConfig::getViewThemeParam()`
  - `Language::getCustomThemeLanguageFiles()`
  - `ShopAdapterInterface`: `getActiveThemesList()`, `getCustomTheme()`, `getActiveThemeId()`, `themeExists()` and `activateTheme()`
- `ThemeSettingChangedEvent`
- `AdminThemeBridgeInterface`, use the DI parameter `oxid_esales.theme.admin.name` instead
- `Internal\Framework\Theme\Event\ThemeActivatedEvent`
- `Config::getTemplateUrl()` and `Config::getTemplateBase()`
- `ViewConfig::getUrlTemplateDir()`

### Fixed
- Password reset links are invalidated when the user's email address or password is changed
- `oe:database:migrate --write-sql` keeps the SQL of all migration sets instead of only the last one [#0006869](https://bugs.oxid-esales.com/view.php?id=6869)
- `class_exists()` checks for unknown classes no longer cause a circular service reference while the DI container is being built
- Product SEO url context is kept when the SEO settings are saved in the admin area, existing entries need to be saved again [#0007952](https://bugs.oxid-esales.com/view.php?id=7952)
- Theme settings with a changed type get the value from `theme.php` and the change is logged
- Storefront rate limit rules apply to `cl`, `fnc` and `lgn_usr` values containing null bytes

### Removed
- PHP v8.3 support
- PHPUnit v12 support
- `oxid-esales/oxideshop-doctrine-migration-wrapper` composer dependency