<?php

/**
 * @file
 * Purge Control settings.
 */

declare(strict_types=1);

$settings['config_exclude_modules'][] = 'purge_control';

if ($settings['environment'] !== ENVIRONMENT_PROD) {
  $config['purge_control.settings']['disable_purge'] = TRUE;
  $config['purge_control.settings']['purge_auto_control'] = FALSE;

  // 'disable_purge' blocks purging, but cache tags are still queued and cron
  // logs the block as an error.
  $config['purge.plugins']['queuers'] = [['plugin_id' => 'coretags', 'status' => FALSE]];
  $config['purge.plugins']['processors'] = [['plugin_id' => 'cron', 'status' => FALSE]];
}
