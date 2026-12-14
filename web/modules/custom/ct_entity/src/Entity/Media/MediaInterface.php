<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Media;

use Drupal\file\FileInterface;
use Drupal\media\MediaInterface as UpstreamMediaInterface;

/**
 * Defines a media item backed by a bundle class.
 */
interface MediaInterface extends UpstreamMediaInterface {

  /**
   * Gets the name of the field the media source reads from.
   *
   * @return string
   *   The source field name.
   */
  public function getSourceFieldName(): string;

  /**
   * Gets the file the source field points at.
   *
   * @return \Drupal\file\FileInterface|null
   *   The file, or NULL when the source field holds no file.
   */
  public function getSourceFile(): ?FileInterface;

}
