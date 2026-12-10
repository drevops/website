<?php

declare(strict_types=1);

namespace Drupal\Tests\do_base\Unit\Hook;

use Drupal\do_base\Entity\Media\Image;
use Drupal\do_base\Entity\Node\Blog;
use Drupal\do_base\Entity\Paragraph\AutomatedList;
use Drupal\do_base\Hook\EntityBundleInfoAlterHook;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests the assignment of bundle classes to bundles.
 */
#[CoversClass(EntityBundleInfoAlterHook::class)]
#[Group('do_base')]
class EntityBundleInfoAlterHookTest extends UnitTestCase {

  /**
   * Tests that installed bundles receive their class.
   */
  public function testAssignsClassesToInstalledBundles(): void {
    $bundles = [
      'node' => [Blog::BUNDLE => ['label' => 'Blog'], 'other' => ['label' => 'Other']],
      'media' => [Image::BUNDLE => ['label' => 'Image']],
      'paragraph' => [AutomatedList::BUNDLE => ['label' => 'Automated list']],
    ];

    new EntityBundleInfoAlterHook()->alter($bundles);

    $this->assertSame(Blog::class, $bundles['node'][Blog::BUNDLE]['class']);
    $this->assertSame(Image::class, $bundles['media'][Image::BUNDLE]['class']);
    $this->assertSame(AutomatedList::class, $bundles['paragraph'][AutomatedList::BUNDLE]['class']);
    $this->assertSame(['label' => 'Other'], $bundles['node']['other'], 'A bundle without a class is left alone.');
  }

  /**
   * Tests that bundles which are not installed are not created.
   */
  public function testSkipsBundlesThatAreNotInstalled(): void {
    $bundles = ['node' => []];

    new EntityBundleInfoAlterHook()->alter($bundles);

    $this->assertSame(['node' => []], $bundles);
  }

}
