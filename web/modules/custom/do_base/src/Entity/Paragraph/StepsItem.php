<?php

declare(strict_types=1);

namespace Drupal\do_base\Entity\Paragraph;

/**
 * Bundle class for the 'Step' paragraph type.
 */
class StepsItem extends AbstractParagraph implements ReceiveFieldInterface, SummaryFieldInterface, TitleFieldInterface {

  use ReceiveFieldTrait;
  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps_item';

}
