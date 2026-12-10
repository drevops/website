<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\Node\AbstractPage;

/**
 * Bundle class for the 'Project' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Project extends AbstractPage implements
  ClientFieldInterface,
  DeliveredAtFieldInterface,
  LiveUrlFieldInterface,
  OssContributionsFieldInterface,
  ProjectStatusFieldInterface,
  RolesFieldInterface,
  SectorFieldInterface,
  ServicesFieldInterface,
  TechnologiesFieldInterface,
  YearFieldInterface {

  use ClientFieldTrait;
  use DeliveredAtFieldTrait;
  use LiveUrlFieldTrait;
  use OssContributionsFieldTrait;
  use ProjectStatusFieldTrait;
  use RolesFieldTrait;
  use SectorFieldTrait;
  use ServicesFieldTrait;
  use TechnologiesFieldTrait;
  use YearFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'project';

}
