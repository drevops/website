<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Node;

/**
 * Defines a node with 'field_do_n_oss_contributions'.
 */
interface OssContributionsFieldInterface {

  /**
   * Gets the open source contribution links.
   *
   * @return \Drupal\link\LinkItemInterface[]
   *   The open source contribution links, in field order.
   */
  public function getOssContributions(): array;

  /**
   * Sets the open source contribution links.
   *
   * @param array<int, array{uri: string, title?: string}> $values
   *   The links, each with a URI and optional title.
   *
   * @return $this
   */
  public function setOssContributions(array $values): static;

}
