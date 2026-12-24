# Threat model: DrevOps website
<!-- threat-model-format: 1 -->

## System
The DrevOps company website: a Drupal 11 site on the CivicTheme theme, built from the Vortex template, single-tenant and exposed to the internet at `www.drevops.com` (production, branch `main`) and `dev.drevops.com` (development, branch `develop`).
It runs as Lagoon containers on amazee.io. Cloudflare holds DNS and sits in front of the origin as a proxy and CDN (proxy role assumed). Custom rules in the Cloudflare zone, set by P7 and described in `docs/edge-rules.md`, block junk requests before the origin. The repository does not enforce them, so no invariant relies on them, and I10 to I13 remain the only controls on private packages. Every non-production environment is provisioned from a copy of the production database, sanitized during provisioning by `drush sql:sanitize` and `scripts/sanitize.sql` while `VORTEX_PROVISION_SANITIZE_DB_SKIP` is `0` in `.env`.
The `shield` module puts HTTP basic auth in front of every environment except production, local and CI. Production runs with `shield_enable: false`. The repository is public, so secrets and the renamed login path live only in environment variables.
Editors and administrators work in the Drupal admin UI. An external agent writes content over a key-authenticated JSON:API surface. The DrevOps maintainers operate the site (assumed).
Doesn't ship: `tests/`, `static-prototype/`, `.github/`, the `require-dev` packages, such as `drupal/bundle_class_generator` (`.docker/cli.dockerfile` installs with `--no-dev`), `web/modules/custom/do_generated_content` (sample content; `scripts/provision-20-generated-content.sh` enables it only in `dev`, `ci` and `local` environments that provision a fresh database) and the modules enabled only by the `dev`, `local` and `ci` config splits, such as `devel` (assumed).

## Principals
- P1 Anonymous visitor: anyone on the internet. Controls: URLs, query strings, request headers, submissions of the `contact` webform, login, password reset and registration forms. Trusted for: nothing beyond `access content` and `view media`.
- P2 Preview link holder: anyone who received a preview URL, with or without an account. Controls: the preview token and the session it binds to. Trusted for: reading the latest revision of 1 node, with its paragraphs and media, until the token expires or is regenerated.
- P3 Authenticated user without an editorial role: an account an administrator created (registration is admin-only). Controls: browser error reports posted to `/client-error-log`, deletion of own files. Trusted for: logging browser errors.
- P4 Content API client: an external agent holding the API key of the `do_content_api_service` account. Controls: the `api-key` header, JSON:API documents, subrequests blueprints and their response tokens, uploaded file bytes and filenames. Trusted for: creating, editing and deleting `blog`, `civictheme_alert`, `civictheme_event`, `civictheme_page` and `project` nodes, every editorial transition including publish, viewing, reverting and deleting past revisions of those 5 types, creating images and allow-listed paragraphs, reading unpublished content and package media.
- P5 Content Author and Content Approver: editorial staff. Controls: rich text in `civictheme_rich_text`, media uploads including SVG images and icons, preview link generation, scheduled transitions. Trusted for: managing content within their role permissions.
- P6 Site Administrator and administrator: site owners in the admin UI. Controls: site configuration, roles, preview link settings, feed settings. Trusted for: everything the admin UI offers (assumed).
- P7 Maintainer: a developer with push access to the repository and access to Lagoon and CI secrets. Controls: code, configuration, environment variables, deployments. Trusted for: everything.
- P8 Pull request author: a contributor, possibly from a fork. Controls: the code, branch name and labels of a pull request that CI builds and tests. Trusted for: nothing. Fork pull requests run without repository secrets (GitHub default for `pull_request`).
- P9 Upstream supplier: publishers of Docker images, Composer and npm packages, GitHub Actions and CDN-hosted scripts. Controls: the content behind each tag, version or URL the project references. Trusted for: the code they publish (assumed).

## Assets
- A1 Unpublished content and pending drafts: early disclosure of pages, projects and announcements.
- A2 Private package files under `private://packages/` and their media metadata: only holders of `access package media` may reach them.
- A3 Integrity of published pages on `www.drevops.com`: defacement, or script running on the company origin against visitors and editors.
- A4 Editor and administrator accounts and sessions: full control of content and configuration.
- A5 The content API key: an administrative credential able to publish and delete pages.
- A6 CI and deployment secrets: `VORTEX_DEPLOY_SSH_PRIVATE_KEY`, `VORTEX_FETCH_DB_SSH_PRIVATE_KEY`, `PACKAGE_TOKEN`, container registry credentials, `CODECOV_TOKEN`.
- A7 The production database, including webform submissions with the personal details of people who send enquiries (stored submissions assumed).
- A8 The site log: entries written from browser error and CSP violation reports, and a copy of every audit trail record, read by administrators and by site administrators through `access site reports`.
- A9 The audit trail and login history tables: usernames, IP addresses and user agents, copied with the production database into other environments.

## Wanted
- W1 A request without `use content authoring api` writes through JSON:API or subrequests, or an API request creates a node that isn't a draft or a paragraph bundle outside the allow-list. Where: S3. Why: the API is the only write path open to a non-browser client (assumed).
- W2 A principal without `access package media` learns that a package exists, reads its metadata or downloads its file, through entity access, a listing, JSON:API, a file route or a cached response. Where: S4, S3. Why: packages are the only private files on the site (assumed).
- W3 Unpublished content becomes reachable without a valid preview token or a view permission, or a shared or browser cache stores a preview response. Where: S5, S1. Why: protects A1 (assumed).
- W4 Script runs on the site origin from content that P4 or P5 controls: rich text, component fields, SVG uploads, log entries. Where: S6, S3, S7. Why: 1 stored script reaches every visitor and every administrator session (assumed).
- W5 An anonymous visitor bypasses the captcha on a public form, creates an account or reaches the login form at `/user/login` when `DRUPAL_USER_PATH` is set. Where: S2. Why: P1 is the least trusted principal (assumed).
- W6 A pull request or an upstream change reads a CI or deployment secret, or runs unreviewed code in a job that holds one. Where: S9, S8. Why: A6 opens production (assumed).
- W7 The content security policy admits an inline script that carries neither the per-response nonce nor the derived navigation hash. Where: S7. Why: the policy is the last control behind W4 (assumed).

## Not wanted

## Validation
- V1 A finding names the principal (P1 to P9), the request or input that principal sends and each step from the entry point to the sink, with file and symbol.
- V2 An access-control finding states the permissions the principal holds in `config/default/user.role.*.yml` and the access result each hook on the path returns.
- V3 A header or policy finding shows the response header from a local build (`curl -sI`), because settings files under `web/sites/default/includes/modules/` override configuration per environment.
- V4 Check behavior with `ahoy test-unit`, `ahoy test-kernel` and `ahoy test-bdd`. The security-relevant Behat features are `tests/behat/features/preview_link.feature`, `package_media.feature`, `csp.feature`, `seckit.feature` and `security_headers.feature`. `ahoy test-bdd -- --tags=@seckit` and `--tags=@csp` run the header checks.
- V5 The unit and kernel tests in `web/modules/custom/do_content_api/tests/` cover content API behavior, including `ServiceRolePermissionsTest` for the service role.

## Surfaces
### S1 Public pages and feeds
- paths: `web/themes/custom/drevops/**`, `web/modules/custom/ct_entity/**`, `web/modules/custom/do_entity/**`, `web/modules/custom/do_feed/**`, `web/modules/custom/do_analytics/**`, `config/default/views.view.*.yml`, `config/default/user.role.anonymous.yml`
- reached by: P1, P2
- input: URL paths, pager and filter query strings, search terms, request headers
- invariants:
  - I1 The anonymous role holds only `access content` and `view media`. Enforced: `config/default/user.role.anonymous.yml` `permissions`, pinned by `PublicAccessConfigTest`.
  - I2 The feed settings form requires `administer site configuration`. Enforced: `web/modules/custom/do_feed/do_feed.routing.yml` `do_feed.settings`.
  - I36 A promo card summary is printed after `Xss::filter()`. Enforced: `web/themes/custom/drevops/includes/cards.inc` `_drevops_preprocess_paragraph__paragraph_field__summary`.
  - I37 A feed takes its title and description only from a list the visitor may view, and the description never reaches Views with a Twig expression in it. Enforced: `web/modules/custom/do_feed/src/Hook/ViewsPreViewHook.php` `preRender`.
  - I38 The share image, the banner preload and the analytics title name referenced media or content only when the visitor may view it. Enforced: `web/modules/custom/do_base/src/Hook/MetatagsAlterHook.php` `socialImageFromThumbnail`, `web/modules/custom/do_base/src/Hook/PageAttachmentsHook.php` `bannerBackgroundUrl`, `web/modules/custom/do_analytics/src/Hook/PreprocessHook.php` `referenceTitle`.
- sinks: Twig rendering of node, paragraph and media fields; Search API Solr queries; RSS output

### S2 Public forms and login
- paths: `config/default/webform.webform.*.yml`, `config/default/contact.form.*.yml`, `config/default/captcha.*.yml`, `config/default/recaptcha_v3.*.yml`, `config/default/image_captcha.settings.yml`, `config/default/user.settings.yml`, `web/sites/default/includes/modules/settings.captcha.php`, `web/sites/default/includes/modules/settings.rename_admin_paths.php`, `web/modules/custom/do_base/js/do_base.recaptcha_v3_guard.js`
- reached by: P1
- input: webform and contact form fields, login credentials, password reset requests
- invariants:
  - I3 A reCAPTCHA v3 captcha point covers `webform_submission_contact_form`, `user_login_form` and `user_pass`. Drupal rejects a token issued for a hostname other than the request host, which I24 limits. The points for `user_register_form` and `contact_message_personal_form` are disabled, because only accounts with `administer users` reach those forms. Enforced: `config/default/captcha.captcha_point.*.yml`, `config/default/recaptcha_v3.settings.yml` `verify_hostname`, `config/default/user.role.*.yml`, pinned by `CaptchaConfigTest`.
  - I4 Only administrators create accounts. Enforced: `config/default/user.settings.yml` `register: admin_only`.
  - I5 When `DRUPAL_USER_PATH` is set, every `/user` route moves to that prefix and `/user/login` returns 404. Enforced: `web/sites/default/includes/modules/settings.rename_admin_paths.php`.
  - I39 The sample webforms `civictheme_enquiry` and `civictheme_feedback` are closed and have no page. Enforced: `config/default/webform.webform.civictheme_*.yml` `status`, `settings.page`, pinned by `PublicAccessConfigTest`.
- sinks: webform submission storage and its handlers, outbound mail

### S3 Content authoring API
- paths: `web/modules/custom/do_content_api/**`, `config/default/jsonapi.settings.yml`, `config/default/key_auth.settings.yml`, `config/default/user.role.do_content_api.yml`
- reached by: P4
- input: `api-key` header, JSON:API documents, subrequests blueprints with `{{requestId.body@$.path}}` tokens, binary uploads to `/jsonapi/media/civictheme_image/field_c_m_image` with a client-chosen filename
- invariants:
  - I6 Every request to a `jsonapi.*` route is denied unless the account holds `use content authoring api`. Enforced: `web/modules/custom/do_content_api/src/EventSubscriber/JsonApiGateSubscriber.php` `onRequest`.
  - I7 A new moderated node saved by an account holding `use content authoring api`, other than user 1, is forced to `draft`. A new moderated media entity is forced to `published`. Enforced: `web/modules/custom/do_content_api/src/Hook/ModerationPolicyHook.php` `entityPresave`.
  - I8 On a non-HTML request, an account holding `use content authoring api` may create only the paragraph bundles in `ALLOWED_PARAGRAPH_BUNDLES`. Every other bundle is forbidden. Enforced: `web/modules/custom/do_content_api/src/Hook/EntityCreateAccessHook.php` `entityCreateAccess`.
  - I9 The API key is read from the `api-key` header only. Outside JSON:API, key authentication is added only to `subrequests.front-controller`, `system.files` and `system.private_file_download`. Enforced: `config/default/key_auth.settings.yml` `detection_methods`, `web/modules/custom/do_content_api/src/Routing/RouteSubscriber.php` `ROUTES`.
  - I30 The service role holds no node permission that spans every content type: no `administer nodes`, no `bypass node access` and no `* all revisions`. It cannot set a node's author, created date, promote, sticky or status fields. Enforced: `config/default/user.role.do_content_api.yml` `permissions`, pinned by `ServiceRolePermissionsTest` and `ServiceRoleAccessTest`.
- sinks: node, paragraph and media save and delete; moderation transitions; file writes to `public://images/` (the field accepts `svg`, sanitized by I31); URL alias and redirect creation

### S4 Private packages
- paths: `web/modules/custom/do_package/**`, `web/modules/custom/do_entity/src/Entity/Media/Package.php`, `config/default/media.type.package.yml`, `config/default/field.*field_do_m_package.yml`
- reached by: P1, P3, P4, P5
- input: media IDs, private file URLs under `/system/files/packages/`, access-checked media and file queries from views and JSON:API
- invariants:
  - I10 Every operation on package media, and its creation, is forbidden to an account without `access package media`. Enforced: `web/modules/custom/do_package/src/Hook/PackageAccessHook.php` `mediaAccess`, `mediaCreateAccess`.
  - I11 For an account without the permission, access-checked queries on `media`, `media_field_data`, `media_revision` or `media_field_revision` exclude the `package` bundle, and queries on `file_managed` exclude `private://packages/` URIs. Enforced: `PackageAccessHook` `queryMediaAccessAlter`, `queryFileAccessAlter`.
  - I12 Package files are stored on the private scheme. Enforced: `config/default/field.storage.media.field_do_m_package.yml` `uri_scheme: private`.
  - I13 Responses from `system.files` and `system.private_file_download` are marked `no_cache`. Enforced: `web/modules/custom/do_package/src/Routing/RouteSubscriber.php` `alterRoutes`.
- sinks: private file download; file deletion in `PackageFileHook`

### S5 Preview links
- paths: `config/default/preview_link.settings.yml`, `web/modules/custom/do_base/src/EventSubscriber/PreviewLinkCacheSubscriber.php`, `web/modules/custom/do_base/src/Hook/PageAttachmentsHook.php`
- reached by: P2, P5
- input: the preview token in the URL, the token bound to the visitor's session
- invariants:
  - I14 Every response on a route flagged `_preview_link_route` carries `Cache-Control: no-store` and trips the page cache kill switch. Enforced: `PreviewLinkCacheSubscriber` `onResponse`.
  - I15 Preview routes emit `noindex, nofollow`. Enforced: `PageAttachmentsHook` `do_base_preview_link_robots`.
  - I16 Neither the anonymous nor the authenticated role holds `generate preview links` or `administer preview link settings`. Enforced: `config/default/user.role.anonymous.yml`, `config/default/user.role.authenticated.yml`.
  - I40 The Google tag never loads on `/preview-link/*`, so no preview token reaches Google. Enforced: `config/default/google_tag.container.*.yml` `conditions.request_path`, pinned by `PublicAccessConfigTest`.
- sinks: rendering the latest revision of a node with its paragraphs and media

### S6 Editorial UI, uploads and browser error log
- paths: `web/modules/custom/do_base/do_base.routing.yml`, `web/modules/custom/do_base/src/Controller/**`, `web/modules/custom/do_base/src/Hook/ClientErrorLogHook.php`, `web/modules/custom/do_base/src/Hook/SvgMediaHook.php`, `web/modules/custom/do_base/src/Hook/SvgFileHook.php`, `web/modules/custom/do_base/src/EventSubscriber/SvgUploadValidationSubscriber.php`, `web/modules/custom/do_base/src/SvgSanitizer.php`, `web/modules/custom/do_base/src/SvgDimensions.php`, `.docker/config/nginx/svg-sandbox.conf`, `web/modules/custom/do_base/js/do_base.client_error_log.js`, `web/modules/custom/do_ai_alt_text/**`, `config/default/user.role.civictheme_*.yml`, `config/default/filter.format.*.yml`, `config/default/field.field.media.*.yml`
- reached by: P3, P5, P6
- input: browser error reports as JSON, rich text, uploaded media files including SVG, image bytes sent to the AI alt-text provider
- invariants:
  - I17 `POST /client-error-log` requires a logged-in user, a JSON content type and a valid `X-CSRF-Token` header. Enforced: `web/modules/custom/do_base/do_base.routing.yml` `do_base.client_error_log`.
  - I18 Each user logs at most 50 reports per hour. The message keeps 4000 characters, every other field keeps 1000, and all values reach the log as placeholders. Enforced: `web/modules/custom/do_base/src/Controller/ClientErrorLogController.php` `log`, `text`.
  - I19 `civictheme_rich_text` runs `filter_html` with a fixed tag and attribute allow-list, and `full_html` is disabled. Enforced: `config/default/filter.format.civictheme_rich_text.yml` `filter_html`, `config/default/filter.format.full_html.yml` `status: false`.
  - I31 Every new SVG file is rewritten without scripts, event handlers and remote references before it is recorded, and an SVG upload that does not parse fails validation. Enforced: `web/modules/custom/do_base/src/Hook/SvgFileHook.php` `presave`, `web/modules/custom/do_base/src/EventSubscriber/SvgUploadValidationSubscriber.php` `onFileValidation`.
  - I32 Nginx serves every `.svg` and `.svgz` file under `sites/*/files` with `Content-Security-Policy: default-src 'none'; ...; sandbox` and `X-Content-Type-Options: nosniff`. The rule is nested in Lagoon's `location /`, so the server-level `/sites/default/files/private/` location keeps precedence for private files. Enforced: `.docker/config/nginx/svg-sandbox.conf`.
- sinks: the Recent log messages report; SVG files served from `public://`; rich text output; requests to the Gemini provider (provider in use assumed from `drupal/gemini_provider`)

### S7 Response headers and content security policy
- paths: `config/default/csp.settings.yml`, `config/default/seckit.settings.yml`, `config/default/http_response_headers.response_header.*.yml`, `web/modules/custom/do_base/src/Hook/PageAttachmentsHook.php`, `web/modules/custom/do_base/src/NavigationScriptHash.php`, `web/modules/custom/do_base/src/EventSubscriber/CdnHostPolicySubscriber.php`, `web/modules/custom/do_base/src/NewRelicBrowserTiming.php`, `web/modules/custom/do_base/src/StackMiddleware/**`, `web/sites/default/includes/modules/settings.csp.php`, `web/sites/default/includes/modules/settings.seckit.php`
- reached by: P1
- input: none directly; the policy governs every page that carries P4 and P5 content
- invariants:
  - I20 The enforced `script-src` carries no `unsafe-inline`. An inline script runs only with the per-response nonce or the hash derived from the core navigation template. Enforced: `config/default/csp.settings.yml` `enforce.directives.script-src`, `PageAttachmentsHook`, `NavigationScriptHash`.
  - I21 The New Relic browser scripts carry the nonce of the response they are injected into. Enforced: `web/modules/custom/do_base/src/StackMiddleware/NewRelicBrowserMiddleware.php`.
  - I22 `frame-ancestors 'none'` and `X-Frame-Options: DENY` refuse framing. Enforced: `config/default/csp.settings.yml` `frame-ancestors`, `config/default/seckit.settings.yml`.
  - I33 `script-src` and `script-src-elem` admit `cdnjs.cloudflare.com`, `cdn.jsdelivr.net` and `unpkg.com` by versioned library path only, never as a whole host. Enforced: `config/default/csp.settings.yml` `enforce.directives.script-src.sources`, `web/modules/custom/do_base/src/EventSubscriber/CdnHostPolicySubscriber.php` `onPolicyAlter`.
  - I41 Every highlight.js and clipboard.js script loaded from `cdnjs.cloudflare.com` carries a Subresource Integrity hash. Enforced: `web/modules/custom/do_base/do_base.libraries.yml`, `web/modules/custom/do_base/src/Hook/LibraryInfoAlterHook.php` `alter`.
- sinks: the `Content-Security-Policy` header; inline scripts added to pages; requests to the Google Analytics hosts that `connect-src` and `img-src` admit

### S8 Runtime settings, containers and dependencies
- paths: `web/sites/default/**`, `docker-compose.yml`, `.docker/**`, `.lagoon.yml`, `scripts/**`, `composer.json`, `composer.lock`, `package.json`, `package-lock.json`, `patches/**`, `patches.lock.json`, `config/default/cloudflare.settings.yml`, `config/default/config_split.config_split.*.yml`, `config/prod/**`
- reached by: P6, P7, P9
- input: environment variables (`DRUPAL_SHIELD_*`, `DRUPAL_TRUSTED_HOSTS`, `DRUPAL_USER_PATH`, `DRUPAL_CLAMAV_*`, `DRUPAL_CLOUDFLARE_API_TOKEN`); the Cloudflare zone IDs under `zones`, set by P6 or P7; the Lagoon base and service images, `drevops/docker-wait-for-dependencies`, `clamav/clamav-debian` and `selenium/standalone-chromium`, each pulled by tag; Composer and npm packages resolved from lock files; Composer patches fetched from drupal.org, each pinned by sha256 in `patches.lock.json`
- invariants:
  - I23 Shield is forced on in every environment other than production, local and CI. Enforced: `web/sites/default/includes/modules/settings.shield.php`.
  - I24 Each host in `DRUPAL_TRUSTED_HOSTS` and `LAGOON_ROUTES` becomes an anchored, regex-escaped trusted host pattern. No pattern matches every `amazee.io` host. Enforced: `web/sites/default/includes/modules/settings.trusted_hosts.php`, `web/sites/default/includes/providers/settings.lagoon.php`.
  - I44 An environment other than local and CI does not start without `DRUPAL_HASH_SALT`. Enforced: `web/sites/default/settings.php`.
  - I25 A production deployment backs the database up first, never overrides the database and never unblocks the admin user. Enforced: `.lagoon.yml` tasks `Backup DB before deployment in production`, `Provision site`.
  - I45 The modules that purge the Cloudflare cache are installed only in production. Enforced: `web/sites/default/includes/modules/settings.config_split.php`, `config/default/config_split.config_split.prod.yml`.
  - I34 (retired)
- sinks: configuration overrides in settings files; provisioning and sanitization scripts; container builds; cache purge requests to the Cloudflare API

### S9 CI and deployment pipeline
- paths: `.github/workflows/**`, `renovate.json`, `.gitleaks.toml`, `package-audit.jsonc`
- reached by: P7, P8, P9
- input: pull request code, `github.head_ref` and labels; `workflow_dispatch` inputs (`deploy_target`, override database, terminal session); action and image references
- invariants:
  - I26 The workflow token defaults to `contents: read`. Enforced: `.github/workflows/audit.yml` and `.github/workflows/build-test-deploy.yml` top-level `permissions`.
  - I27 The `drevops/ci-runner` image is pinned by sha256 digest in every job of `audit.yml` and `build-test-deploy.yml`. Enforced: `jobs.*.container.image` in both files.
  - I28 Every third-party action in `audit.yml` and `build-test-deploy.yml` is pinned by commit SHA. Enforced: the `uses:` lines in both files.
  - I29 Both workflows trigger on `pull_request` and never on `pull_request_target`, so fork pull requests run without repository secrets. Enforced: the `on:` block of both files.
  - I42 The database dump that CI saves in the Actions cache is sanitized before the export: no account emails, password hashes, API keys, login history, audit trail or preview tokens. Enforced: `.github/workflows/build-test-deploy.yml` `Export DB`, `scripts/sanitize.sql`.
  - I43 The Diffy CLI runs only when it matches a committed sha256 checksum. Enforced: `.github/workflows/test-vr.yml` `Install Diffy CLI`.
- sinks: deploy and database-fetch SSH keys; `PACKAGE_TOKEN` and registry credentials in job environments; the tmate debug session; the Lagoon deployment

### S10 Audit trail, login history and login email
- paths: `config/default/admin_audit_trail*.yml`, `config/default/login_history.settings.yml`, `config/default/views.view.admin_audit_trail.yml`, `config/default/views.view.login_history.yml`, `web/modules/custom/do_base/src/Hook/LoginEmailHook.php`
- reached by: P1, P3, P4, P5, P6
- input: usernames typed into failed logins, `User-Agent` headers, entity titles, filenames and redirect paths
- invariants:
  - I35 Only the `administrator` role holds `access admin audit trail`, `configure admin audit trail`, `view all login histories` and `administer login history`. Enforced: `config/default/user.role.*.yml`, pinned by `AuditTrailConfigTest`.
- sinks: the reports at `/admin/reports/audit-trail`, `/admin/reports/audit-trail/legacy`, `/admin/reports/login-history` and `/user/%/login-history`; the site log; an email to the site address on every login

## Global invariants
- G1 No credential, API key or renamed login path is committed. Each comes from the environment or the database. Enforced: `web/sites/default/includes/modules/settings.shield.php`, `web/sites/default/includes/modules/settings.rename_admin_paths.php`, `.gitleaks.toml`.
- G2 Neither the anonymous nor the authenticated role holds an editorial, preview link, package or API permission. Enforced: `config/default/user.role.anonymous.yml`, `config/default/user.role.authenticated.yml`.
- G3 Every Drupal response carries the enforced content security policy and the headers listed in `docs/security-headers.md`. Enforced: `config/default/csp.settings.yml`, `config/default/seckit.settings.yml`, `config/default/http_response_headers.response_header.*.yml`.
