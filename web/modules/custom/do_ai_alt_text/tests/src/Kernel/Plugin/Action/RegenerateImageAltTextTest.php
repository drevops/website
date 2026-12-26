<?php

declare(strict_types=1);

namespace Drupal\Tests\do_ai_alt_text\Kernel\Plugin\Action;

use Drupal\do_ai_alt_text\AltTextGenerator;
use Drupal\do_ai_alt_text\Exception\AltTextGenerationException;
use Drupal\do_ai_alt_text\Plugin\Action\RegenerateImageAltText;
use Drupal\file\Entity\File;
use Drupal\KernelTests\KernelTestBase;
use Drupal\media\MediaInterface;
use Drupal\Tests\do_ai_alt_text\Traits\ImageMediaCreationTrait;
use Drupal\Tests\media\Traits\MediaTypeCreationTrait;
use Drupal\Tests\user\Traits\UserCreationTrait;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;
use PHPUnit\Framework\MockObject\MockObject;
use Psr\Log\LoggerInterface;

/**
 * Tests for RegenerateImageAltText.
 */
#[CoversClass(RegenerateImageAltText::class)]
#[Group('do_ai_alt_text')]
#[RunTestsInSeparateProcesses]
class RegenerateImageAltTextTest extends KernelTestBase {

  use ImageMediaCreationTrait;
  use MediaTypeCreationTrait;
  use UserCreationTrait;

  /**
   * {@inheritdoc}
   */
  protected static $modules = [
    'system',
    'user',
    'field',
    'file',
    'image',
    'media',
    'key',
    'ai',
    'ai_image_alt_text',
    'do_ai_alt_text',
  ];

  /**
   * Generator the action delegates to.
   */
  protected MockObject $generator;

  /**
   * Entries written to the logger while a case runs.
   */
  protected array $logRecords = [];

  /**
   * {@inheritdoc}
   */
  protected function setUp(): void {
    parent::setUp();

    $this->installEntitySchema('user');
    $this->installEntitySchema('file');
    $this->installEntitySchema('media');
    $this->installSchema('file', ['file_usage']);
    $this->installConfig(['field', 'system', 'image', 'media', 'ai_image_alt_text']);

    $this->generator = $this->createMock(AltTextGenerator::class);
    $this->container->set('do_ai_alt_text.generator', $this->generator);

    $logger = $this->createMock(LoggerInterface::class);
    $logger->method('log')->willReturnCallback(function (mixed $level, string|\Stringable $message, array $context): void {
      $this->logRecords[] = ['message' => (string) $message, 'context' => $context];
    });
    $this->container->get('logger.factory')->addLogger($logger);

    $this->createMediaType('image', ['id' => 'test_image', 'label' => 'Image']);

    // Reserve uid 1; the superuser bypasses permission checks, so the actors
    // created in each case must be regular accounts.
    $this->createUser();
    $this->setCurrentUser($this->createUser(['generate ai alt tags', 'update any media']));
  }

  /**
   * {@inheritdoc}
   */
  protected function tearDown(): void {
    $batch = &batch_get();
    $batch = [];

    parent::tearDown();
  }

  /**
   * Tests running the action on a single item.
   */
  public function testExecute(): void {
    // A media item is handed to the generator.
    $media = $this->createTestMedia();
    $this->generator->expects($this->once())->method('regenerateForMedia')->with($media)->willReturn(1);
    $this->action()->execute($media);

    // An unauthorised caller never reaches the provider.
    $this->resetState();
    $this->setCurrentUser($this->createUser(['update any media']));
    $this->generator->expects($this->never())->method('regenerateForMedia');
    $this->action()->execute($this->createTestMedia());

    // Anything other than a media item is ignored.
    $this->resetState();
    $this->generator->expects($this->never())->method('regenerateForMedia');
    $this->action()->execute();
    $this->action()->execute(File::create(['uri' => 'public://ignored.png']));

    // A generator failure is logged instead of aborting the run.
    $this->resetState();
    $this->generator->method('regenerateForMedia')->willThrowException(new AltTextGenerationException('Quota exceeded.'));
    $this->action()->execute($this->createTestMedia());

    $this->assertContains('Could not re-generate alt text for media @id: @message', array_column($this->logRecords, 'message'));
    $this->assertSame('Quota exceeded.', end($this->logRecords)['context']['@message']);
  }

  /**
   * Tests who is allowed to run the action, and on what.
   */
  public function testAccess(): void {
    /** @var array<string, array{string[], bool}> $cases */
    $cases = [
      'no permissions' => [[], FALSE],
      'can generate but cannot edit media' => [['generate ai alt tags'], FALSE],
      'can edit media but cannot generate' => [['update any media'], FALSE],
      'can generate and can edit media' => [['generate ai alt tags', 'update any media'], TRUE],
    ];
    $media = $this->createTestMedia();

    foreach ($cases as $label => [$permissions, $expected]) {
      $this->assertSame($expected, $this->action()->access($media, $this->createUser($permissions)), $label);
    }

    $this->assertTrue($this->action()->access($media), 'The current user is used when no account is given.');

    $account = $this->createUser(['generate ai alt tags', 'update any media']);
    $result = $this->action()->access(File::create(['uri' => 'public://ignored.png']), $account, TRUE);
    $this->assertTrue($result->isForbidden(), 'Anything other than a media item is refused.');
  }

  /**
   * Tests that a selection is turned into one batch operation per media item.
   */
  public function testExecuteMultiple(): void {
    $this->action()->executeMultiple([File::create(['uri' => 'public://ignored.png'])]);
    $empty_batch = batch_get();
    $this->assertSame([], $empty_batch, 'A selection without media queues nothing.');

    $first = $this->createTestMedia();
    $second = $this->createTestMedia();
    $this->action()->executeMultiple([$first, $second]);

    $batch = batch_get();
    $this->assertCount(1, $batch['sets']);
    $this->assertSame([
      [[RegenerateImageAltText::class, 'batchRegenerate'], [$first->id()]],
      [[RegenerateImageAltText::class, 'batchRegenerate'], [$second->id()]],
    ], $batch['sets'][0]['operations']);
  }

  /**
   * Tests the outcome a batch operation records for each media item.
   */
  public function testBatchRegenerate(): void {
    /** @var array<string, array{int, bool, string}> $outcomes */
    $outcomes = [
      'image described' => [1, FALSE, RegenerateImageAltText::RESULT_UPDATED],
      'nothing to describe' => [0, FALSE, RegenerateImageAltText::RESULT_SKIPPED],
      'provider failed' => [0, TRUE, RegenerateImageAltText::RESULT_FAILED],
    ];

    foreach ($outcomes as $label => [$regenerated, $fails, $expected]) {
      $this->resetState();

      if ($fails) {
        $this->generator->method('regenerateForMedia')->willThrowException(new AltTextGenerationException('Quota exceeded.'));
      }
      else {
        $this->generator->method('regenerateForMedia')->willReturn($regenerated);
      }

      $context = ['results' => []];
      RegenerateImageAltText::batchRegenerate((int) $this->createTestMedia()->id(), $context);
      $this->assertSame(1, $context['results'][$expected], $label);
    }

    // Access is checked again before an image is described.
    $inaccessible = [
      'no permissions' => [],
      'cannot edit media' => ['generate ai alt tags'],
      'cannot generate' => ['update any media'],
    ];

    foreach ($inaccessible as $label => $permissions) {
      $this->resetState();
      $this->setCurrentUser($this->createUser($permissions));
      $this->generator->expects($this->never())->method('regenerateForMedia');

      $context = ['results' => []];
      RegenerateImageAltText::batchRegenerate((int) $this->createTestMedia()->id(), $context);
      $this->assertSame(1, $context['results'][RegenerateImageAltText::RESULT_INACCESSIBLE], $label);
    }

    $this->resetState();
    $this->generator->expects($this->never())->method('regenerateForMedia');
    $context = ['results' => []];
    RegenerateImageAltText::batchRegenerate(404, $context);
    $this->assertSame(1, $context['results'][RegenerateImageAltText::RESULT_INACCESSIBLE], 'deleted media');
  }

  /**
   * Tests the summary reported once the batch has run.
   */
  public function testBatchFinished(): void {
    /** @var array<string, array{bool, array<string, int>, string, string}> $cases */
    $cases = [
      'interrupted batch' => [FALSE, [], 'error', 'Re-generating image alt text did not finish.'],
      'one item described' => [TRUE, ['updated' => 1], 'status', 'Re-generated the alt text of 1 media item.'],
      'several items described' => [TRUE, ['updated' => 4], 'status', 'Re-generated the alt text of 4 media items.'],
      'nothing described' => [TRUE, [], 'status', 'Re-generated the alt text of 0 media items.'],
      'items skipped' => [TRUE, ['skipped' => 2], 'warning', '2 media items had no image to describe.'],
      'one item skipped' => [TRUE, ['skipped' => 1], 'warning', '1 media item had no image to describe.'],
      'items inaccessible' => [TRUE, ['inaccessible' => 2], 'warning', '2 media items were deleted or are no longer yours to edit.'],
      'one item inaccessible' => [TRUE, ['inaccessible' => 1], 'warning', '1 media item was deleted or is no longer yours to edit.'],
      'items failed' => [TRUE, ['failed' => 3], 'error', 'The alt text of 3 media items could not be re-generated. Check the logs for details.'],
    ];

    foreach ($cases as $label => [$success, $results, $type, $expected]) {
      $this->resetState();

      RegenerateImageAltText::batchFinished($success, $results);

      $messages = \Drupal::messenger()->messagesByType($type);
      $this->assertSame($expected, (string) reset($messages), $label);
    }
  }

  /**
   * Restores the generator, log, messages and user a case starts from.
   */
  protected function resetState(): void {
    $this->generator = $this->createMock(AltTextGenerator::class);
    $this->container->set('do_ai_alt_text.generator', $this->generator);
    $this->logRecords = [];
    \Drupal::messenger()->deleteAll();
    $this->setCurrentUser($this->createUser(['generate ai alt tags', 'update any media']));
  }

  /**
   * Returns the action under test.
   */
  protected function action(): RegenerateImageAltText {
    $action = $this->container->get('plugin.manager.action')->createInstance('do_ai_alt_text_regenerate');
    $this->assertInstanceOf(RegenerateImageAltText::class, $action);

    return $action;
  }

  /**
   * Creates a media item holding the fixture image.
   */
  protected function createTestMedia(): MediaInterface {
    return $this->createImageMedia('test_image', $this->getSourceFieldName('test_image'), 'Hand written alt text.');
  }

}
