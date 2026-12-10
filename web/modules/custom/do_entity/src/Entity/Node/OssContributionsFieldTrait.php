<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

/**
 * Provides the {@see OssContributionsFieldInterface} methods.
 */
trait OssContributionsFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getOssContributions(): array {
    return $this->getFieldLinks('field_do_n_oss_contributions');
  }

  /**
   * {@inheritdoc}
   */
  public function setOssContributions(array $values): static {
    $this->set('field_do_n_oss_contributions', array_values($values));

    return $this;
  }

}
