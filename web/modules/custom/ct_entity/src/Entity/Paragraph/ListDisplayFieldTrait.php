<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\link\LinkItemInterface;

/**
 * Provides the list display fields of paragraphs.
 *
 * Implements ListDisplayFieldInterface by reading
 * 'field_c_p_list_column_count', 'field_c_p_list_fill_width',
 * 'field_c_p_list_link_above' and 'field_c_p_list_link_below'.
 */
trait ListDisplayFieldTrait {

  /**
   * {@inheritdoc}
   */
  public function getListColumnCount(): ?int {
    return $this->getFieldInteger('field_c_p_list_column_count');
  }

  /**
   * {@inheritdoc}
   */
  public function setListColumnCount(?int $value): static {
    $this->set('field_c_p_list_column_count', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getListFillWidth(): bool {
    return $this->getFieldBoolean('field_c_p_list_fill_width');
  }

  /**
   * {@inheritdoc}
   */
  public function setListFillWidth(bool $value): static {
    $this->set('field_c_p_list_fill_width', $value);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getListLinkAbove(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_above')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setListLinkAbove(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_above', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

  /**
   * {@inheritdoc}
   */
  public function getListLinkBelow(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_list_link_below')[0] ?? NULL;
  }

  /**
   * {@inheritdoc}
   */
  public function setListLinkBelow(string $uri, string $title = ''): static {
    $this->set('field_c_p_list_link_below', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
