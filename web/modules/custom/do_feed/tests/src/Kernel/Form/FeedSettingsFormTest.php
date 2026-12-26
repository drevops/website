<?php

declare(strict_types=1);

namespace Drupal\Tests\do_feed\Kernel\Form;

use Drupal\Core\Form\FormState;
use Drupal\do_feed\Form\FeedSettingsForm;
use Drupal\KernelTests\KernelTestBase;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for FeedSettingsForm.
 */
#[CoversClass(FeedSettingsForm::class)]
#[Group('do_feed')]
#[RunTestsInSeparateProcesses]
class FeedSettingsFormTest extends KernelTestBase {

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'taxonomy',
    'path_alias',
    'views',
    'do_feed',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installConfig(['do_feed']);
  }

  /**
   * Tests that the form shows the stored path prefix and saves a new one.
   */
  public function testPathPrefix(): void {
    $form_object = FeedSettingsForm::create($this->container);
    $this->assertEquals('do_feed_settings_form', $form_object->getFormId());
    $this->assertEquals(['do_feed.settings'], new \ReflectionMethod($form_object, 'getEditableConfigNames')->invoke($form_object));

    $form = $form_object->buildForm([], new FormState());
    $this->assertArrayHasKey('path_prefix', $form);
    $this->assertEquals('textfield', $form['path_prefix']['#type']);
    $this->assertTrue($form['path_prefix']['#required']);
    $this->assertEquals('feed', $form['path_prefix']['#default_value']);

    foreach (['rss', 'custom-feed', 'f'] as $prefix) {
      $form_state = new FormState();
      $form_state->setValue('path_prefix', $prefix);
      $form = [];
      FeedSettingsForm::create($this->container)->submitForm($form, $form_state);

      $this->assertEquals($prefix, $this->config('do_feed.settings')->get('path_prefix'), $prefix);

      $form = FeedSettingsForm::create($this->container)->buildForm([], new FormState());
      $this->assertEquals($prefix, $form['path_prefix']['#default_value'], $prefix);
    }
  }

}
