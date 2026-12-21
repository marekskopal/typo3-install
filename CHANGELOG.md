# Changelog

All notable changes to `marekskopal/typo3-install` are documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.1.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

### Added

- `install.sh` scaffolds a complete TYPO3 v14.3 project. It asks for the project name, machine name, production hostname, target directory, development HTTP/HTTPS ports (default 4100/4200), extensions, languages and default language, optional database setup and git init. A PHP entry point (`bin/generate.php`) passes the answers to generator classes under `src/Generator/`.
- Generated project: `composer.json` with the TYPO3 v14.3 core packages, a local `packages/ms_web` theme extension (SCSS, Fluid page templates, navigation, TypoScript, page TSconfig), site configuration under `config/sites/`, `config/system/settings.php` and `additional.php`, `public/.htaccess`, `.editorconfig`, `.gitignore`, `.env` / `.env.example`, and a Gulp + Sass build (`package.json`, `gulpfile.js`, `pnpm-workspace.yaml`).
- Docker setup in the generated project: a multi-stage `Dockerfile` (PHP/Apache, Composer, Node frontend build), `docker-compose.yml`, Apache vhost and PHP ini under `docker/`, and an nginx reverse proxy with TLS under `proxy/`. Locales are generated in the image for every selected language.
- Extension catalog of `marekskopal/typo3-*` packages. `typo3-core` is always installed; the optional ones are google-font, fontawesome, faq, features, instafeed, mailchimp, pricing, recipe, reference, team, timeline, darts, mcp-server and mcp-docs. Each is required at its current `^major.minor`.
- Languages: Czech, English and German, with a choice of default language.
- Optional database setup against a running MySQL. It creates the schema with `typo3 setup`, the admin backend user (Argon2i password hash), the page tree (root page, "Information" folder, 404 page) and the default `fileadmin` file storage.
- CLI flags for every prompt, so the installer can run unattended: `--name`, `--machine-name`, `--hostname`, `--target-dir`, `--http-port`, `--ssl-port`, `--extensions`, `--languages`, `--default-language`, `--setup-db` / `--no-setup-db`, `--db-host`, `--db-port`, `--db-name`, `--db-user`, `--db-password`, `--admin-username`, `--admin-email`, `--admin-password`, `--init-git` / `--no-init-git`, plus `-y` / `--yes` (use defaults for everything not given), `--list-extensions` and `--help`. Flags and prompts can be mixed.
- `bootstrap.sh` runs the installer without cloning: `bash <(curl -fsSL …/bootstrap.sh)`. It clones the scaffolder into a temp directory, runs `composer install` and `install.sh` from the current directory, and removes the temp directory on exit.
- Arrow-key and spacebar multi-select prompts for extensions and languages (via `laravel/prompts`), replacing the toggle-by-number loop.
- `--ssl-cert` / `--ssl-key` set the development certificate and key for the nginx proxy (written to `.env` as `PROXY_SSL_CERT` / `PROXY_SSL_KEY`). `/ssl` is git-ignored in the generated project.
- `--mcp-base-path` sets the MCP endpoint path of `typo3-mcp-server` (default `/mcp`), for hosts where another app owns `/mcp`.
- `--skip-docker` leaves out `docker-compose.yml` and `proxy/` for a project that goes into an existing Docker stack. The final instructions then explain how to wire the site into that stack.
- The generated site config has a `csp.yaml` with TYPO3's default Content Security Policy, extended for Google Fonts when `typo3-google-font` is installed.
- The generated image's entrypoint flushes caches and runs `extension:setup` before Apache starts, so new tables and columns are created on deploy.
- Generated `.dockerignore` (keeps `vendor/`, `node_modules/` and `var/` out of the build context) and `public/fileadmin/.htaccess` (hardening for user uploads).
- `typo3-gallery` (photo albums with a lightbox) in the extension catalog, at `^1.0`.
- Generated `bin/deploy.sh` for deploying on a server without Docker: it takes a lock, refuses to run over local changes in tracked files, pulls with `--ff-only` and re-runs its pulled version, then runs `composer install --no-dev`, `pnpm install` and `pnpm build`, `extension:setup`, `cache:flush` and `cache:warmup`.
- Unit tests for the composer.json, site config, settings and Docker generators.
- README sections on the available extensions, the development SSL certificate, the Docker stack, the template layout and running the installer in a container. Also a Claude Code skill (`.claude/skills/typo3-web-install/`) with a walkthrough and an installer Dockerfile.

### Changed

- Site sets are wired through a `dependencies:` block in the site's `config.yaml` (fluid-styled-content, other `marekskopal` extensions, then typo3-core and typo3-web) instead of a seeded `sys_template` record.
- The site base comes from `%env(TYPO3_BASE_URL)%` instead of `/`, so one config serves every host and canonical, hreflang and sitemap URLs are absolute. Language bases are `/<code>/`.
- Secrets come from the environment. `TYPO3_ENCRYPTION_KEY` and `TYPO3_INSTALL_TOOL_PASSWORD` are generated into `.env` and read in `additional.php`. Because `settings.php` holds no secrets, it is now committed.
- The URL scheme comes from the proxy: Apache sets `HTTPS` from `X-Forwarded-Proto` instead of `reverseProxySSL '*'`, which forced https.
- `systemMaintainers` is empty (every admin), and the noreply sender address drops a leading `www.` of the hostname.
- Database setup writes the chosen credentials, `MYSQL_HOST` and `MYSQL_PORT` to `.env`, as the site's container sees them (`host.docker.internal` for the host's own database). This lets the installer run in a container on the database's network.
- The admin user is created first and owns the pages, which get TYPO3's default permissions. The root, Information and 404 pages are translated into every additional language.
- Only `public/fileadmin` and `var/` are Docker volumes; a volume over `public/` hid the rebuilt image's assets.
- File contents moved from generator classes into `templates/` files rendered by `AbstractGenerator::renderTemplate()`.
- Updated Docker images: `php:8.5.12-apache`, `mlocati/php-extension-installer:2.13.2`, `composer:2.11.1`, `node:24.22.2` and `nginx:1.31.8-alpine`. The proxy now sends its security headers on every response and adds `X-Content-Type-Options`.
- `public/.htaccess` is rebased on TYPO3 14.3's root htaccess (blocks `.neon`, excludes `_assets/`, supports `.mjs`). Sass is bumped to `^1.107.1`.
- The Sass partials use `@use` instead of the deprecated `@import`.
- Extension constraints raised to their current releases: `typo3-core` `^14.1`, instafeed `^3.0`, recipe `^2.1`, mcp-server `^1.4`, and newer minors for the others.
- `MYSQL_USER` in the generated `.env` defaults to `root`.

### Fixed

- Every request to a generated site answered 500: the nginx proxy sent its upstream name (`http_web`) as the `Host` header, and TYPO3 14 checks the raw `Host` header against `trustedHostsPattern` (not `X-Forwarded-Host`). The proxy now passes the client's `Host` header.
- Content elements and the navigation could render with the core and fluid-styled-content defaults instead of the theme's templates. TYPO3 orders sets by their own dependencies, not by the order of the site's `dependencies:` list, and the generated `ms_web` set had none, so fluid-styled-content could load after it and reset `lib.contentElement`. The `ms_web` set now depends on every other set of the site.
- Choosing N languages or extensions in the multi-select registered only N-1.
- Schema creation used the non-existent `database:updateschema` command. It now runs `typo3 setup` and keeps the custom `settings.php`. The `ms_web` package is generated before the first `composer install`, so its path repository resolves. Composer failures are no longer hidden by piping.
- The default language is always asked in interactive mode.
- `pnpm install` failed on the ignored native build of `@parcel/watcher`; `pnpm-workspace.yaml` now disables that build.
- In the generated `Dockerfile`: a typo in the `FROM` directive, the missing copy of `pnpm-workspace.yaml`, and the locale block, which uncommented locales without compiling them.
- The generated `docker-compose.yml` was invalid YAML after it moved into a template.
- The sitemap did not work: the site now depends on `typo3/seo-sitemap`, and a PageType enhancer maps `sitemap.xml` on any base.
- Second-language home pages returned 500 because the 404 error page had no translation.
- The project name is escaped in the generated `ext_emconf.php`, and `setup.typoscript` blocks are separated by blank lines.
- `config/system/additional.php` was never generated. It now reads the database credentials, SMTP settings, error display and reverse proxy IP from the environment.
- Apache logs go to `var/log/`, and that directory is created so Apache can open its log files on first boot. The `.htaccess` passes the `Authorization` header through and routes `typo3/` requests to `index.php`.

### Removed

- `typo3/cms-recordlist` and `typo3/cms-t3editor` from the generated `composer.json` (part of `typo3/cms-backend` since v12/v13).
- The `ms_web` `View/Content` layout scaffolding and its `lib.contentElement` TypoScript paths.
- The `always_populate_raw_post_data` PHP setting (removed in PHP 7.0), the unused `MYSQL_ROOT_PASSWORD` in `.env`, and the no-op `service apache2 restart` in the Dockerfile.

[Unreleased]: https://github.com/marekskopal/typo3-install/commits/main
