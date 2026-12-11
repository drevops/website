<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\paragraphs\ParagraphInterface;

/**
 * Provides the banner content fields of content items.
 *
 * Implements BannerContentFieldInterface by reading 'field_c_n_banner_title',
 * 'field_c_n_banner_hide_breadcrumb', 'field_c_n_banner_components' and
 * 'field_c_n_banner_components_bott'.
 *
 * @generated bundle_class_generator
 */
trait BannerContentFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_title')]
  public function getBannerTitle(): ?string {
    return $this->getFieldString('field_c_n_banner_title');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_title')]
  public function setBannerTitle(?string $value): static {
    $this->set('field_c_n_banner_title', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_hide_breadcrumb')]
  public function getBannerHideBreadcrumb(): bool {
    return $this->getFieldBoolean('field_c_n_banner_hide_breadcrumb');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_hide_breadcrumb')]
  public function setBannerHideBreadcrumb(bool $value): static {
    $this->set('field_c_n_banner_hide_breadcrumb', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_components')]
  public function getBannerComponents(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_banner_components'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_components')]
  public function setBannerComponents(array $values): static {
    $this->set('field_c_n_banner_components', array_values($values));

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_components_bott')]
  public function getBannerComponentsBottom(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_n_banner_components_bott'), static fn(mixed $entity): bool => $entity instanceof ParagraphInterface);
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_n_banner_components_bott')]
  public function setBannerComponentsBottom(array $values): static {
    $this->set('field_c_n_banner_components_bott', array_values($values));

    return $this;
  }

}
