# Content security policy

This document describes **what** the policy admits on this site and why. The module that emits it is [`csp`](https://www.drupal.org/project/csp).

## Where the policy lives

`config/default/csp.settings.yml` holds the enforced directives and their source lists. Two sources are not in that file, because they are per-response and are attached by `PageAttachmentsHook` instead: a nonce and a hash.

## Inline scripts

`script-src` carries no `unsafe-inline`, so an inline `<script>` runs only if the policy names it.

- **The nonce** is generated per response by the `csp` module. Every response asks for one, which is what puts `nonce-{value}` in the directive. Nothing but the module generates it.
- **The hash** covers the inline script that core's navigation toolbar renders to set the admin sidebar's state before first paint. That script carries no nonce, so a hash is the only source that admits it. Without it the script is blocked, the console reports the violation, and editors see the sidebar flash from collapsed to expanded on every admin page.

A hash is not a secret: it is a digest of code that ships in Drupal core, it is published in the response header on every request, and it admits exactly one byte-identical script and nothing else. What must stay unpredictable is the nonce, and that never leaves the request it was made for.

### New Relic browser monitoring

On Lagoon, the New Relic PHP agent injects 2 inline `NREUM` scripts into HTML pages, and neither carries the nonce. `NewRelicBrowserMiddleware` in `do_base` turns that injection off and adds both scripts itself. Each script carries the nonce from the response's `Content-Security-Policy` header. The middleware wraps the page cache, so a cached page gets scripts that match the policy it's served with.

The scripts load the agent from `https://js-agent.newrelic.com` and send data to `https://bam.nr-data.net`, so `script-src` and `connect-src` list both hosts. Locally and in CI the New Relic extension isn't loaded, so the middleware changes nothing.

A report whose `script-sample` starts with `window.NREUM` or `(window.NREUM||` means a New Relic script went out without the nonce. Check that `do_base` is enabled and that the response's policy carries a nonce.

## The hash is derived, not recorded

`NavigationScriptHash` reads `core/modules/navigation/layouts/navigation.html.twig`, hashes each inline script it holds, and caches the result. Nothing digest-like is committed, so a core release that edits that script cannot leave a stale value behind.

It logs a warning to the `do_base` channel and returns no hash when it cannot account for a script:

| Warning | Meaning |
|---|---|
| `... is not readable` | The template moved or the module is gone. Check whether core still renders a toolbar script at all. |
| `... holds no inline script this can read` | Core restructured the template. If it now renders the script with a nonce, delete the hash attachment; otherwise adjust the extraction. |
| `... carries Twig syntax` | Core made the script dynamic, so its rendered bytes cannot be known from the template. A nonce is the only remaining option, which means asking core for one. |

`PageAttachmentsTest::testAllowedHashMatchesTheTemplate()` asserts the derivation still reads the template core currently ships, so any of the above fails in continuous integration rather than only appearing in a log.

## Violation reports

Browsers send every violation to `/report-csp-violation`. The `seckit` module serves that path and logs each report as a warning of type `seckit`. On any environment, open **Reports > Recent log messages** and filter by the `seckit` type. To read the local reports from the command line, run:

```bash
ahoy drush watchdog:show --type=seckit --extended
```

`script-src` carries `'report-sample'`, so a report about a blocked inline script holds the script's first 40 characters in `script-sample`. `script-src-elem` either repeats `script-src` or falls back to it, so both directives carry the flag. The `csp` module omits `script-src-elem` when it matches `script-src`.

To find where a blocked script comes from, search `web/` for its sample:

- If the sample matches code the site renders, admit that script with a nonce or a derived hash, the same way as the navigation toolbar script.
- If nothing in `web/` matches, search the page's rendered source, because Twig can assemble a script from parts.
- If the rendered source doesn't hold it either, a script the page loads, such as Google Tag Manager, can create it at runtime. Find the script's initiator in the browser's developer tools before you decide.
- If the report stops in a browser profile with no extensions, an extension added the script, and its reports need no fix.

## Public CDNs are admitted by path

`cdnjs.cloudflare.com`, `cdn.jsdelivr.net` and `unpkg.com` serve any published package, so a whole-host source admits every script on them. `script-src` lists each library the site loads from them by its versioned path instead, such as `https://cdnjs.cloudflare.com/ajax/libs/highlight.js/11.9.0/`.

The `csp` module adds the host of every external library an enabled extension declares. `CdnHostPolicySubscriber` in `do_base` removes those 3 hosts from `script-src` and `script-src-elem` after the module adds them. `style-src` keeps them, because it already carries `'unsafe-inline'`.

Each highlight.js and clipboard.js script also carries a Subresource Integrity hash. `do_base.libraries.yml` holds the hashes of the 3 extra languages, and `LibraryInfoAlterHook` in `do_base` adds the hashes of the 2 scripts the `highlight_js` module declares. When the module moves to another version, `LibraryInfoAlterHookTest` fails until you replace the hashes.

A library that moves to a new version or a new path is blocked until its path is listed. The browser console reports the blocked URL, and a `seckit` log entry records it.

## Adding an external source

Add the host to the matching directive in `config/default/csp.settings.yml` and export. For a script on 1 of the public CDNs, add its versioned path instead of the host. Prefer self-hosting the asset: the fonts this site serves were moved off `fonts.googleapis.com` for that reason, and the policy has had no Google Fonts source since. See [Front-end performance](performance.md#fonts-are-served-from-this-origin).

## Related

- [Security headers](security-headers.md) - the other security headers, including `X-Frame-Options`, which repeats `frame-ancestors`
- [Front-end performance](performance.md) - self-hosted fonts, and the editor stylesheets the policy would otherwise block
- [SEO](seo.md) - meta tags, share cards and structured data
