<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\link\LinkItemInterface;

/**
 * Provides the list display fields of paragraphs.
 *
 * Implements ListDisplayFieldInterface by reading
 * 'field_c_p_list_column_count', 'field_c_p_list_fill_width',
 * 'field_c_p_list_link_above' and 'field_c_p_list_link_below'.
 *
 * @generated bundle_class_generator
 */
trait ListDisplayFieldTrait {

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_column_count')]
  public function getListColumnCount(): ?int {
    return $this->getFieldInteger('field_c_p_list_column_count');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_column_count')]
  public function setListColumnCount(?int $value): static {
    $this->set('field_c_p_list_column_count', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_fill_width')]
  public function getListFillWidth(): bool {
    return $this->getFieldBoolean('field_c_p_list_fill_width');
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_fill_width')]
  public function setListFillWidth(bool $value): static {
    $this->set('field_c_p_list_fill_width', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_link_above')]
  public function getListLinkAbove(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_above')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_link_above')]
  public function setListLinkAbove(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_above', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_link_below')]
  public function getListLinkBelow(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_below')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  #[ReadsField('field_c_p_list_link_below')]
  public function setListLinkBelow(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_below', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
