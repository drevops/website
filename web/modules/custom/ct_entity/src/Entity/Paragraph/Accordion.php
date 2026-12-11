<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\paragraphs\ParagraphInterface as UpstreamParagraphInterface;

/**
 * Bundle class for the 'Accordion' paragraphs type.
 */
class Accordion extends AbstractParagraph implements BackgroundFieldInterface, ExpandFieldInterface, ThemeFieldInterface, VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ExpandFieldTrait;
  use ThemeFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion';

  /**
   * Gets the entities 'Panels' references.
   *
   * @return \Drupal\paragraphs\ParagraphInterface[]
   *   The entities, keyed by field delta.
   */
  public function getPanels(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_panels'), static fn(mixed $entity): bool => $entity instanceof UpstreamParagraphInterface);
  }

  /**
   * Sets the entities 'Panels' references.
   *
   * @param \Drupal\paragraphs\ParagraphInterface[] $values
   *   The entities.
   */
  public function setPanels(array $values): static {
    $this->set('field_c_p_panels', array_values($values));

    return $this;
  }

}
