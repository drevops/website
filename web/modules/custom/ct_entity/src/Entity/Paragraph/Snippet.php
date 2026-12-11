<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\ct_entity\Entity\LinkFieldInterface;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;

/**
 * Bundle class for the 'Snippet' paragraphs type.
 *
 * @generated bundle_class_generator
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
