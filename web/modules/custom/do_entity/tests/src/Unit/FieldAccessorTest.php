<?php

declare(strict_types=1);

namespace Drupal\Tests\do_entity\Unit;

use Drupal\do_entity\Entity\Node\Project;
use Drupal\do_entity\Entity\Node\ProjectStatusLabelTrait;
use Drupal\do_entity\Entity\Paragraph\AutomatedList;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\CoversTrait;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\MockObject\MockObject;

/**
 * Tests the hand-written site accessors and override inheritance.
 *
 * The generated accessors are covered by DoEntityFieldAccessorTest.
 */
#[CoversClass(AutomatedList::class)]
#[CoversClass(Project::class)]
#[CoversTrait(ProjectStatusLabelTrait::class)]
#[Group('do_entity')]
class FieldAccessorTest extends UnitTestCase {

  /**
   * Tests the label of the project status.
   */
  #[DataProvider('dataProviderGetProjectStatusLabel')]
  public function testGetProjectStatusLabel(?string $key, ?string $expected): void {
    $entity = $this->mockEntity(Project::class, ['getFieldString', 'getProjectStatusAllowedValues']);
    $entity->method('getFieldString')->with('field_do_n_status')->willReturn($key);
    $entity->method('getProjectStatusAllowedValues')->willReturn(['completed' => 'Completed', 'ongoing' => 'Ongoing']);

    $this->assertSame($expected, $entity->getProjectStatusLabel());
  }

  /**
   * Data provider for testGetProjectStatusLabel.
   */
  public static function dataProviderGetProjectStatusLabel(): \Iterator {
    yield 'empty field' => [NULL, NULL];
    yield 'allowed key' => ['completed', 'Completed'];
    yield 'retired key' => ['archived', 'archived'];
  }

  /**
   * Tests that a site override keeps the CivicTheme getters of its parent.
   */
  public function testOverrideInheritsCivicthemeGetters(): void {
    $entity = $this->mockEntity(AutomatedList::class, ['getFieldString']);
    $entity->expects($this->once())->method('getFieldString')->with('field_c_p_list_content_type')->willReturn('blog');

    $this->assertSame('blog', $entity->getListContentType());
  }

  /**
   * Creates a bundle class mock that stubs only the given methods.
   *
   * @param class-string<T> $class
   *   The bundle class.
   * @param list<non-empty-string> $methods
   *   The methods to stub.
   *
   * @return T&\PHPUnit\Framework\MockObject\MockObject
   *   The mock.
   *
   * @template T of object
   */
  protected function mockEntity(string $class, array $methods): MockObject {
    return $this->getMockBuilder($class)->disableOriginalConstructor()->onlyMethods($methods)->getMock();
  }

}
