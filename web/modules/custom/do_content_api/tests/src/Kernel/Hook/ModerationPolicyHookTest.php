<?php

declare(strict_types=1);

namespace Drupal\Tests\do_content_api\Kernel\Hook;

use Drupal\Core\Session\AccountInterface;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use Drupal\node\Entity\Node;
use Drupal\node\Entity\NodeType;
use Drupal\node\NodeInterface;
use Drupal\user\Entity\User;
use Drupal\Tests\content_moderation\Traits\ContentModerationTestTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use Drupal\do_content_api\Hook\ModerationPolicyHook;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests for ModerationPolicyHook.
 */
#[CoversClass(ModerationPolicyHook::class)]
#[Group('do_content_api')]
#[RunTestsInSeparateProcesses]
class ModerationPolicyHookTest extends KernelTestBase {

  use ContentModerationTestTrait;
  use MediaTypeCreationTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'node',
    'field',
    'text',
    'filter',
    'options',
    'workflows',
    'content_moderation',
    'media',
    'image',
    'file',
    'paragraphs',
    'entity_reference_revisions',
    'serialization',
    'jsonapi',
    'key_auth',
    'subrequests',
    'do_content_api',
  ];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('node');
    $this->installEntitySchema('media');
    $this->installEntitySchema('file');
    $this->installEntitySchema('content_moderation_state');
    $this->installSchema('file', ['file_usage']);
    $this->installSchema('node', ['node_access']);
    $this->installConfig(['filter']);

    NodeType::create(['type' => 'civictheme_page', 'name' => 'Page'])->save();
    $this->createMediaType('image', ['id' => 'civictheme_image', 'label' => 'Image']);

    $workflow = $this->createEditorialWorkflow();
    $this->addEntityTypeAndBundleToWorkflow($workflow, 'node', 'civictheme_page');
    $this->addEntityTypeAndBundleToWorkflow($workflow, 'media', 'civictheme_image');
    $workflow->save();

    // Reserve uid 1; the superuser bypasses permission checks, so the test
    // actors created in each case must be regular accounts.
    $this->createUser();
  }

  /**
   * Tests the state of content an API actor creates.
   */
  public function testApiAuthoring(): void {
    $this->setCurrentUser($this->createAccount(['use content authoring api']));

    foreach (['published', 'needs_review', 'draft'] as $state) {
      $node = $this->createPage($state);

      $this->assertSame('draft', $node->get('moderation_state')->value, $state);
      $this->assertFalse($node->isPublished(), $state);
    }

    $media = $this->createImage('draft');
    $this->assertSame('published', $media->get('moderation_state')->value);
    $this->assertTrue($media->isPublished());

    // A config entity has no moderation state to change.
    NodeType::create(['type' => 'test_config', 'name' => '[TEST] Config'])->save();
    $this->assertSame('[TEST] Config', NodeType::load('test_config')?->label());
  }

  /**
   * Tests that a later state change by an API actor is honoured.
   */
  public function testApiUpdateAfterAuthoring(): void {
    $this->setCurrentUser($this->createAccount(['use content authoring api']));

    $node = $this->createPage('draft');
    $this->assertSame('draft', $node->get('moderation_state')->value);
    $node->set('moderation_state', 'published');
    $node->save();
    $this->assertSame('published', $node->get('moderation_state')->value);
    $this->assertTrue($node->isPublished());

    $media = $this->createImage('draft');
    $this->assertSame('published', $media->get('moderation_state')->value);
    $media->set('moderation_state', 'draft');
    $media->save();
    $this->assertSame('draft', $media->get('moderation_state')->value);
  }

  /**
   * Tests that pages created by other accounts keep their state.
   */
  public function testOtherAccountsAreUnaffected(): void {
    // User 1 bypasses every permission check, so it passes the API permission
    // check without holding the permission.
    $superuser = User::load(1);
    $this->assertInstanceOf(User::class, $superuser);

    $accounts = [
      'editor' => $this->createAccount(['administer nodes']),
      'superuser' => $superuser,
    ];

    foreach ($accounts as $label => $account) {
      $this->setCurrentUser($account);
      $node = $this->createPage('published');

      $this->assertSame('published', $node->get('moderation_state')->value, $label);
      $this->assertTrue($node->isPublished(), $label);
    }
  }

  /**
   * Creates a regular account holding the given permissions.
   */
  protected function createAccount(array $permissions): AccountInterface {
    $account = $this->createUser($permissions);
    $this->assertInstanceOf(AccountInterface::class, $account);

    return $account;
  }

  /**
   * Creates a page in the given moderation state.
   */
  protected function createPage(string $state): NodeInterface {
    $node = Node::create(['type' => 'civictheme_page', 'title' => '[TEST] Page', 'moderation_state' => $state]);
    $node->save();

    return $node;
  }

  /**
   * Creates an image media item in the given moderation state.
   */
  protected function createImage(string $state): MediaInterface {
    $media = Media::create(['bundle' => 'civictheme_image', 'name' => '[TEST] Image', 'moderation_state' => $state]);
    $media->save();

    return $media;
  }

}
