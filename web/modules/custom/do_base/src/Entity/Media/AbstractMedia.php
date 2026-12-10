<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Media;

use Drupal\do_base\Entity\BundleGuardTrait;
use Drupal\do_base\Entity\FieldTrait;
use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;

/**
 * Base class for media bundle classes.
 */
abstract class AbstractMedia extends Media implements MediaInterface {

  use BundleGuardTrait;
  use FieldTrait;

  /**
   * The machine name of the bundle the class represents.
   */
  public const ?string BUNDLE = NULL;

  /**
   * {@inheritdoc}
   */
  public function getSourceFieldName(): string {
    return (string) ($this->getSource()->getConfiguration()['source_field'] ?? '');
  }

  /**
   * {@inheritdoc}
   */
  public function getSourceFile(): ?FileInterface {
    $field_name = $this->getSourceFieldName();

    // A remote source such as oEmbed stores a URL rather than a file.
    if ($field_name === '' || !$this->hasField($field_name)) {
      return NULL;
    }

    $file = $this->getFieldReferencedEntity($field_name);

    return $file instanceof FileInterface ? $file : NULL;
  }

}
