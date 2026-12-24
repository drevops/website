# Testing

This document describes **what** testing conventions and agreements apply to
this project.

## PHPUnit conventions

Unit, Kernel, Functional tests.

See [documentation](https://www.vortextemplate.com/docs/development/testing/phpunit)
on how to run tests, configure environment variables and code coverage, and use
test reports in continuous integration pipeline.

### What not to test

A test earns its run time by failing when code in this repository breaks. Don't add these tests to any suite, and delete the ones you come across:

- **Tests of exported configuration.** A test that reads `config/default/*.yml` and asserts its values repeats the file, so every deliberate change has to be made twice. Roles and permissions count as configuration. A test may load configuration as input when the subject is code in this repository.
- **Tests of deploy and update hooks.** A `hook_deploy_NAME()` or `hook_update_N()` implementation runs once per environment. When a hook needs logic worth testing, move the logic to a helper function and test that function.
- **Tests of library definitions and other static YAML.** Test the code that reads or alters the definition instead.
- **Scaffold examples.** Vortex ships an `ExampleTest` for each test type. Delete the files if a Vortex update restores them.

Check behavior that depends on configuration, such as who can open a page, with a Behat scenario against the built site. See [Behat conventions](#behat-conventions).

### Test class structure

All PHPUnit tests must follow this structure:

```php
<?php

namespace Drupal\Tests\my_module\Unit;

use Drupal\my_module\MyClass;
use Drupal\Tests\UnitTestCase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;

/**
 * Tests for MyClass.
 */
#[CoversClass(MyClass::class)]
#[Group('my_module')]
class MyClassTest extends UnitTestCase {

  /**
   * Test that something works.
   */
  public function testSomethingWorks(): void {
    // Prepare.
    $input = 'test';

    // Act.
    $result = (new MyClass())->doSomething($input);

    // Assert.
    $this->assertEquals('expected', $result);
  }

}
```

### Base test classes

- **Unit** - `Drupal\Tests\UnitTestCase` - Testing isolated PHP classes
- **Kernel** - `Drupal\KernelTests\KernelTestBase` - Testing with database/services
- **Functional** - `Drupal\Tests\BrowserTestBase` - Testing with full browser
- **FunctionalJavascript** - `Drupal\FunctionalJavascriptTests\WebDriverTestBase` - Testing browser interaction with JavaScript

### Test data conventions

- **Always prefix test content**: `[TEST] Node Title`
- **Use data providers**: For testing multiple input/output combinations in Unit tests
  - Must be a public static method
  - Must follow naming convention `dataProvider<MethodName>`
  - Must be placed after the test method it provides data for.
- **Use unique identifiers**: Include test class or method name in test data

### Data providers

Use data providers for testing multiple input/output combinations in Unit tests. Kernel tests loop over cases instead, as described in [Testing services](#testing-services-kernel-tests).

```php
use PHPUnit\Framework\Attributes\DataProvider;

/**
 * Test my function with various inputs.
 */
#[DataProvider('dataProviderMyFunction')]
public function testMyFunction(string $input, string $expected): void {
  $this->assertEquals($expected, my_function($input));
}

/**
 * Data provider for testMyFunction.
 */
public static function dataProviderMyFunction(): array {
  return [
    'empty string' => ['', ''],
    'simple string' => ['hello', 'HELLO'],
    'with numbers' => ['test123', 'TEST123'],
  ];
}
```

### Testing services (Kernel tests)

Each Kernel test case installs Drupal again in a process of its own, which takes several seconds. A method without a data provider is 1 case, and a method with one is 1 case per row. Keep the number of methods low without dropping assertions:

- Write 1 method per behavior, usually 1 to 5 per class.
- Put input and output combinations in a `$cases` array and loop over it. Don't use a data provider.
- Pass the case label as the message of every assertion, so a failure names its case.
- Reset whatever a case changes before the next case runs, such as messages, logs, the current user and static caches. Give fixtures a name of their own in each case.
- Put a case that can't be undone at the end of its method, such as one that deletes a shared fixture or rebuilds the container. Give a second such case its own method.
- Test an exception with `try` and `catch`. Catch the exact exception class, and make `$this->fail()` the next line of the `try` block after the call. With `expectException()`, the method stops at the exception and later cases never run.
- Merge classes that install the same modules and test the same behavior.
- Move logic that needs no container to a Unit test.

The following test covers 2 cases in 1 method:

```php
<?php

namespace Drupal\Tests\my_module\Kernel;

use Drupal\KernelTests\KernelTestBase;
use Drupal\my_module\MyService;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for MyService.
 */
#[CoversClass(MyService::class)]
#[Group('my_module')]
#[RunTestsInSeparateProcesses]
class MyServiceTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = ['my_module', 'node', 'user'];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();
    $this->installEntitySchema('node');
    $this->installEntitySchema('user');
  }

  /**
   * Test service method.
   */
  public function testServiceMethod(): void {
    $cases = [
      'published' => [TRUE, 'visible'],
      'unpublished' => [FALSE, 'hidden'],
    ];

    foreach ($cases as $label => [$status, $expected]) {
      $result = $this->container->get('my_module.my_service')->doSomething($status);

      $this->assertSame($expected, $result, $label);
    }
  }

}
```

## Behat conventions

BDD end-to-end tests.

See [documentation](https://www.vortextemplate.com/docs/development/testing/behat)
on how to run Behat tests, configure environment variables, and use test reports
in continuous integration pipeline.

### User story format

All Behat features must follow this format:

```gherkin
Feature: [Feature name]

  As a [user type]
  I want to [action/goal]
  So that [benefit/outcome]
```

### Standard user types

Use these consistent user type descriptions:

```gherkin
As a site visitor          # Anonymous users
As a site administrator    # Admin users
As a content editor        # Content management users
As a authenticated user    # Logged-in users
```

### Test data conventions

- **Always prefix test content**: `[TEST] Page Title`
- **Use numbered patterns**: `[TEST] Topic 1`, `[TEST] Topic 2`
- **Avoid real names**: Don't use "Workshop" or "Training"
- **Be descriptive**: `[TEST] Event with All Fields`

### Example feature file

```gherkin
Feature: Homepage

  As a site visitor
  I want to access the homepage
  So that I can view the main landing page and navigate the site

  Scenario: View homepage content
    Given I am on the homepage
    Then I should see "[TEST] Welcome Message"
    And I should see the text "About Us" in the region "header_middle_3"
```

### Content type testing process

When creating comprehensive tests for content types:

1. Analyze configuration first

   - Check `config/default/field.field.node.[type].*.yml`
   - Review `core.entity_view_display.node.[type].default.yml`
   - Identify visible vs hidden fields

2. Create supporting entities

  ```gherkin
  Background:
    Given the following "tags" terms exist:
      | name              |
      | [TEST] Topic 1    |
      | [TEST] Topic 2    |

    And the following "image" media exist:
      | name                    |
      | [TEST] Featured Image 1 |
  ```

3. Test all visible fields

  ```gherkin
  Scenario: View complete content with all fields
    Given the following "page" content exists:
      | title                     | body                          | field_tags         |
      | [TEST] Complete Page Test | [TEST] This is the body text. | [TEST] Topic 1     |
    When I visit "[TEST] Complete Page Test"
    Then I should see "[TEST] Complete Page Test"
    And I should see "[TEST] This is the body text."
    And I should see "[TEST] Topic 1"
  ```
