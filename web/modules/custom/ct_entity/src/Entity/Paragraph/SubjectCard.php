<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

/**
 * Bundle class for the 'Subject card' paragraph type.
 */
class SubjectCard extends AbstractParagraph implements ImageFieldInterface, TitleFieldInterface {

  use ImageFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_subject_card';

}
