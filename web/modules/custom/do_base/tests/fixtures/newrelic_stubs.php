<?php

/**
 * @file
 * Stand-ins for the functions the New Relic PHP extension provides.
 *
 * Declared in the global namespace, so this file must only be loaded in a
 * test that runs in a separate process.
 */

declare(strict_types=1);

/**
 * Stand-in for the extension's header snippet function.
 */
function newrelic_get_browser_timing_header(bool $include_tags = TRUE): string {
  return 'HEADER:' . var_export($include_tags, TRUE);
}

/**
 * Stand-in for the extension's footer snippet function.
 */
function newrelic_get_browser_timing_footer(bool $include_tags = TRUE): string {
  return 'FOOTER:' . var_export($include_tags, TRUE);
}

/**
 * Stand-in for the extension's automatic instrumentation switch.
 */
function newrelic_disable_autorum(): bool {
  $GLOBALS['do_base_newrelic_autorum_disabled'] = TRUE;

  return TRUE;
}
