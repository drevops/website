# Edge rules

This page lists the Cloudflare rules that block junk requests before they reach the site. It's for maintainers who need to change a rule or find out why Cloudflare blocked a request.

Bots request files that the site never serves, and Drupal has to start up to reject most of those requests. These rules make Cloudflare reject them with a 403.

## Rules in the zone

The rules are custom rules in the `drevops.com` zone, under **Security**. Cloudflare holds the only live copy, so update this page after you change a rule there.

| Rule | Hosts | Blocks |
|---|---|---|
| Block known probe URLs | Every host in the zone | PHP files, WordPress paths, `.env`, `.git` and other common scanner targets |
| Block source maps on www | `www.drevops.com` | Paths ending in `.js.map` or `.css.map` |
| Block archive, dump and hidden file guesses on www | `www.drevops.com` | Archive, database dump and backup extensions, and any path with a segment that starts with a dot |

The 2 `www` rules match only the Drupal site, because `clients.drevops.com` serves real source maps. Requests to `drevops.com` redirect to `www.drevops.com`, where all 3 rules apply.

## Source maps

The rule expression in Cloudflare is:

```text
http.host eq "www.drevops.com" and (ends_with(lower(http.request.uri.path), ".js.map") or ends_with(lower(http.request.uri.path), ".css.map"))
```

The rule also blocks the source maps that ship with Drupal core and the PhotoSwipe library. Only browser developer tools load them.

## Archives, dumps and hidden files

The rule blocks these extensions:

- **Archives:** `.zip`, `.7z`, `.tar`, `.gz`, `.tgz`, `.rar`, `.bz2`, `.xz`
- **Databases:** `.sql`, `.dump`, `.sqlite`, `.sqlite3`, `.db`
- **Backups:** `.bak`, `.old`, `.backup`

The expression has this shape, with 1 `ends_with` clause for each extension:

```text
http.host eq "www.drevops.com" and not starts_with(http.request.uri.path, "/.well-known/") and not starts_with(http.request.uri.path, "/system/files/") and (http.request.uri.path contains "/." or ends_with(lower(http.request.uri.path), ".zip") or ...)
```

Keep both exemptions when you edit the rule:

- `/.well-known/` holds `security.txt`.
- `/system/files/` serves the private packages, which are ZIP and 7z files.

A public file on `www.drevops.com` with one of these extensions, such as a ZIP under `/sites/default/files/`, returns a 403. Add an exemption for its path before you publish it.

## Resized images have no rule

Drupal adds an `itok` token to the address of each resized image and creates the image only when the token is valid. After that, the web server returns the image to requests that have no token. Search engine crawlers request images this way, so a rule would block images that work.

## Change a rule

Measure the traffic a new pattern matches before you block it:

1. In Cloudflare, open the traffic analytics for the `drevops.com` zone.
2. Filter by the host and the path pattern, over the longest period available.
3. Check the requests that returned 200, 206, 304 or a redirect. The rule would block every one of them.
4. Copy the current expression, so you can restore it.
5. Edit the rule, then run the checks in [Verify the rules](#verify-the-rules).

To undo a change, paste the copied expression back into the rule.

## Verify the rules

Send a request that each `www` rule blocks:

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://www.drevops.com/probe.js.map
curl -s -o /dev/null -w '%{http_code}\n' https://www.drevops.com/probe.zip
```

Confirm that both commands print `403`. Then request the exempted paths:

```bash
curl -s -o /dev/null -w '%{http_code}\n' https://www.drevops.com/.well-known/security.txt
curl -s -o /dev/null -w '%{http_code}\n' https://www.drevops.com/system/files/packages/probe.zip
```

Confirm that the first command prints `200` and the second prints `404`. A `404` means the request passed the rules, because Cloudflare blocks with a `403`.

## Related

- [Security headers](security-headers.md) - the headers Drupal sends and the CAA record in the same zone
- [Performance](performance.md) - image styles and resized images
