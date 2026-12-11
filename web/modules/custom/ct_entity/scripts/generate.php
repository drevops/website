<?php

/**
 * @file
 * Generates the ct_entity field interfaces, field traits and bundle classes.
 *
 * Reads the bundles and fields CivicTheme ships in its config/install and
 * writes 1 interface and 1 trait per field and 1 class per bundle, plus the
 * generated accessor test. Run it after a CivicTheme upgrade:
 *
 * @code
 * ahoy drush php:script web/modules/custom/ct_entity/scripts/generate.php
 * @endcode
 */

declare(strict_types=1);

require_once __DIR__ . '/CtEntityGenerator.php';

$ct_entity_generator = new CtEntityGenerator(dirname(__DIR__), DRUPAL_ROOT . '/' . \Drupal::service('extension.list.theme')->getPath('civictheme') . '/config/install');
echo $ct_entity_generator->generate();
