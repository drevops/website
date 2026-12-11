<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Accordion panel' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class AccordionPanel extends AbstractParagraph implements ContentFieldInterface, ExpandFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use ExpandFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion_panel';

}
