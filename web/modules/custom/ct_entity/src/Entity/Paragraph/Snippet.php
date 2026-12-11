<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Snippet' paragraph type.
 */
class Snippet extends AbstractParagraph implements LinkFieldInterface, SummaryFieldInterface, ThemeFieldInterface, TitleFieldInterface, TopicsFieldInterface {

  use LinkFieldTrait;
  use SummaryFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use TopicsFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_snippet';

}
