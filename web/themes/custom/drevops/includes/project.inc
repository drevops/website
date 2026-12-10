<?php

/**
 * @file
 * Project node functions.
 */

declare(strict_types=1);

use Drupal\do_entity\Entity\Node\Project;
use Drupal\link\LinkItemInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Pre-process Project nodes.
 *
 * CivicTheme resolves full-view node preprocessing by bundle name, calling
 * `_civictheme_preprocess_node__<bundle>__full()` when such a function exists,
 * so each content type owns its own full-view theming.
 */
function _civictheme_preprocess_node__project__full(array &$variables): void {
  $node = $variables['node'] ?? NULL;

  if (!$node instanceof Project) {
    return;
  }

  // The page title is rendered by the page template, so leaving the node label
  // in place would repeat it on revision pages.
  unset($variables['label']);

  // Each of these carries its own render weight, so the call order here does
  // not decide where the section ends up on the page.
  _drevops_project_add_contributions($node, $variables);
  _drevops_node_add_topic_tags($node, $variables);
  _drevops_project_add_at_a_glance($node, $variables);
  _drevops_node_add_table_of_contents($node, $variables);
}

/**
 * Prepends the "At a glance" panel to a project's content.
 */
function _drevops_project_add_at_a_glance(Project $project, array &$variables): void {
  $rows = _drevops_project_at_a_glance_rows($project, $variables);

  if ($rows === []) {
    return;
  }

  array_unshift($variables['content'], [
    '#type' => 'component',
    '#component' => 'drevops:at-a-glance',
    '#props' => [
      'title' => (string) t('At a glance'),
      'rows' => $rows,
      'vertical_spacing' => 'both',
    ],
    '#weight' => -90,
  ]);
}

/**
 * Appends the open source contributions list to a project's content.
 */
function _drevops_project_add_contributions(Project $project, array &$variables): void {
  $links = _drevops_project_link_values($project->getOssContributions());

  if ($links === []) {
    return;
  }

  $variables['content'][] = [
    '#type' => 'component',
    '#component' => 'drevops:link-list',
    '#props' => [
      'title' => (string) t('Open source contributions'),
      'links' => $links,
      'vertical_spacing' => 'both',
    ],
    '#weight' => 90,
  ];
}

/**
 * Builds the label and value rows of the "At a glance" panel.
 *
 * A row whose field holds no value is left out entirely, so a project that
 * cannot name its client or its live site renders no empty label.
 */
function _drevops_project_at_a_glance_rows(Project $project, array &$variables): array {
  $live_url = $project->getLiveUrl();
  $sector = $project->getSector();

  $rows = [
    [t('Client'), _drevops_project_text_values([$project->getClient()])],
    [t('Role'), _drevops_project_text_values($project->getRoles())],
    [t('Delivered at'), _drevops_project_text_values([$project->getDeliveredAt()])],
    [t('Year'), _drevops_project_text_values([$project->getYear()])],
    [t('Status'), _drevops_project_text_values([$project->getProjectStatusLabel()])],
    [t('Live site'), _drevops_project_link_values($live_url instanceof LinkItemInterface ? [$live_url] : [])],
    [t('Sector'), _drevops_project_entity_values($sector instanceof TermInterface ? [$sector] : [], $variables)],
    [t('Services'), _drevops_project_entity_values($project->getServices(), $variables)],
    [t('Technologies'), _drevops_project_entity_values($project->getTechnologies(), $variables)],
  ];

  $result = [];

  foreach ($rows as [$label, $values]) {
    if ($values !== []) {
      $result[] = ['label' => (string) $label, 'values' => $values];
    }
  }

  return $result;
}

/**
 * Resolves plain values into text rows, dropping empty ones.
 *
 * @param array<int, string|int|null> $texts
 *   The values read from the project.
 */
function _drevops_project_text_values(array $texts): array {
  $values = [];

  foreach ($texts as $text) {
    $text = trim((string) $text);

    if ($text === '') {
      continue;
    }

    $values[] = ['text' => $text];
  }

  return $values;
}

/**
 * Resolves link items into link rows.
 *
 * @param \Drupal\link\LinkItemInterface[] $links
 *   The link items read from the project.
 */
function _drevops_project_link_values(array $links): array {
  $values = [];

  foreach ($links as $link) {
    $url = $link->getUrl();
    $address = $url->toString();
    $text = trim((string) $link->get('title')->getValue());

    $values[] = [
      'text' => $text !== '' ? $text : $address,
      'url' => $address,
      'is_external' => $url->isExternal(),
    ];
  }

  return $values;
}

/**
 * Resolves referenced entities into links to their own pages.
 *
 * @param \Drupal\Core\Entity\EntityInterface[] $entities
 *   The entities read from the project.
 * @param array $variables
 *   The build the access cacheability is applied to.
 */
function _drevops_project_entity_values(array $entities, array &$variables): array {
  $values = [];

  foreach (_drevops_viewable_entities($entities, $variables) as $entity) {
    $values[] = [
      'text' => (string) $entity->label(),
      'url' => $entity->toUrl()->toString(),
    ];
  }

  return $values;
}
