<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Paragraph;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\ct_entity\Entity\Paragraph\SummaryFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\SummaryFieldTrait;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldInterface;
use Drupal\ct_entity\Entity\Paragraph\TitleFieldTrait;

/**
 * Bundle class for the 'Step' paragraph type.
 */
#[Bundle(
  entityType: 'paragraph',
  bundle: self::BUNDLE,
)]
class StepsItem extends AbstractParagraph implements ReceiveFieldInterface, SummaryFieldInterface, TitleFieldInterface {

  use ReceiveFieldTrait;
  use SummaryFieldTrait;
  use TitleFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'steps_item';

}
