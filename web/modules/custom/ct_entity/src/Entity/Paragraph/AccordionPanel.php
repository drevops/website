<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Accordion panel' paragraph type.
 */
class AccordionPanel extends AbstractParagraph implements ContentFieldInterface, TitleFieldInterface {

  use ContentFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_accordion_panel';

}
