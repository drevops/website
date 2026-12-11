<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\link\LinkItemInterface;

/**
 * Bundle class for the 'Map' paragraphs type.
 */
class Map extends AbstractParagraph implements BackgroundFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_map';

  /**
   * Gets the 'Address' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  public function getAddress(): ?string {
    return $this->getFieldString('field_c_p_address');
  }

  /**
   * Sets the 'Address' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  public function setAddress(?string $value): static {
    $this->set('field_c_p_address', $value);

    return $this;
  }

  /**
   * Gets the 'Embed URL' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getEmbedUrl(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_embed_url')[0] ?? NULL;
  }

  /**
   * Sets the 'Embed URL' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setEmbedUrl(string $uri, string $title = ''): static {
    $this->set('field_c_p_embed_url', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

  /**
   * Gets the 'View link' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  public function getViewLink(): ?LinkItemInterface {
    return $this->getFieldLinks('field_c_p_view_link')[0] ?? NULL;
  }

  /**
   * Sets the 'View link' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setViewLink(string $uri, string $title = ''): static {
    $this->set('field_c_p_view_link', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

}
