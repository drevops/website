<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Media;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Media\AbstractMedia;
use Drupal\file\FileInterface;

/**
 * Bundle class for the 'Package' media type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'media',
  bundle: self::BUNDLE,
)]
class Package extends AbstractMedia {

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'package';

  /**
   * Gets the entity 'File' references.
   *
   * @return \Drupal\file\FileInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_do_m_package')]
  public function getPackage(): ?FileInterface {
    $entity = $this->getFieldReferencedEntity('field_do_m_package');

    return $entity instanceof FileInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'File' references.
   *
   * @param \Drupal\file\FileInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_do_m_package')]
  public function setPackage(?FileInterface $value): static {
    $this->set('field_do_m_package', $value);

    return $this;
  }

}
