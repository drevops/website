<?php

declare(strict_types=1);

namespace Drupal\bcg_fixture_mixed\Entity\Node;

use BcgCore\CoreEntity;

/**
 * Bundle class for the 'Note' content type, registered by the alter hook.
 */
class Note extends CoreEntity {

  /**
   * {@inheritdoc}
   */
  public const ?string BUNDLE = 'fx_note';

}
