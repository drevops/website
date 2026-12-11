<?php

declare(strict_types=1);

namespace Drupal\Tests\ct_entity\Unit;

use Drupal\ct_entity\Entity\BlockContent\AbstractBlockContent;
use Drupal\ct_entity\Entity\BundleGuardTrait;
use Drupal\ct_entity\Entity\Media\AbstractMedia;
use Drupal\ct_entity\Entity\Node\AbstractNode;
use Drupal\ct_entity\Entity\Paragraph\AbstractParagraph;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests that a bundle class must name the bundle it represents.
 */
#[CoversTrait(BundleGuardTrait::class)]
#[Group('ct_entity')]
class BundleGuardTraitTest extends UnitTestCase {

  /**
   * Tests constructing a bundle class without a bundle name.
   */
  #[DataProvider('dataProviderConstructorRejectsMissingBundle')]
  public function testConstructorRejectsMissingBundle(\Closure $create): void {
    $this->expectException(\LogicException::class);
    $this->expectExceptionMessageMatches('/does not set the BUNDLE constant/');

    $create();
  }

  /**
   * Data provider for testConstructorRejectsMissingBundle.
   */
  public static function dataProviderConstructorRejectsMissingBundle(): \Iterator {
    yield 'node' => [static fn(): AbstractNode => new class([], 'node') extends AbstractNode {}];
    yield 'media' => [static fn(): AbstractMedia => new class([], 'media') extends AbstractMedia {}];
    yield 'paragraph' => [static fn(): AbstractParagraph => new class([], 'paragraph') extends AbstractParagraph {}];
    yield 'block content' => [static fn(): AbstractBlockContent => new class([], 'block_content') extends AbstractBlockContent {}];
  }

}
