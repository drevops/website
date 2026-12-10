<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Snippet' paragraph type.
 */
class Snippet extends AbstractParagraph implements SummaryFieldInterface, TitleFieldInterface {

  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_snippet';

}
