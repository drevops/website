<?php

declare(strict_types=1);

namespace Drupal\Tests\do_package\Kernel;

use Drupal\Core\Entity\RevisionableStorageInterface;
use Drupal\do_package\Hook\PackageAccessHook;
use Drupal\do_package\Hook\PackageFileHook;
use Drupal\file\Entity\File;
use Drupal\file\FileInterface;
use Drupal\media\Entity\Media;
use Drupal\media\MediaInterface;
use PHPUnit\Framework\Attributes\CoversClass;
use PHPUnit\Framework\Attributes\Group;
use PHPUnit\Framework\Attributes\RunTestsInSeparateProcesses;

/**
 * Tests that package files are deleted once no package references them.
 */
#[CoversClass(PackageFileHook::class)]
#[Group('do_package')]
#[RunTestsInSeparateProcesses]
class PackageFileTest extends PackageKernelTestBase {

  /**
   * Tests which files deleting a package or a revision deletes.
   */
  public function testDelete(): void {
    // Deleting a package deletes the files of all its revisions.
    $first = $this->createFile(PackageAccessHook::DIRECTORY . 'package-first.zip');
    $second = $this->createFile(PackageAccessHook::DIRECTORY . 'package-second.zip');
    $package = $this->createPackage($first);
    $this->replaceFile($package, $second, TRUE);
    $package->delete();

    $this->assertFileRemoved($first);
    $this->assertFileRemoved($second);

    // A file another package uses is kept.
    $file = $this->createFile(PackageAccessHook::DIRECTORY . 'shared-package.zip');
    $package = $this->createPackage($file);
    $this->createPackage($file);
    $package->delete();

    $this->assertFileKept($file);

    // A file another module uses is kept.
    $file = $this->createFile(PackageAccessHook::DIRECTORY . 'shared-module.zip');
    $package = $this->createPackage($file);
    $this->container->get('file.usage')->add($file, 'editor', 'node', '1');
    $package->delete();

    $this->assertFileKept($file);

    // Deleting a revision deletes a file no other revision holds.
    $first = $this->createFile(PackageAccessHook::DIRECTORY . 'revision-first.zip');
    $second = $this->createFile(PackageAccessHook::DIRECTORY . 'revision-second.zip');
    $package = $this->createPackage($first);
    $first_revision_id = $package->getRevisionId();
    $package->setNewRevision();
    $package->save();
    $second_revision_id = $package->getRevisionId();
    $this->replaceFile($package, $second, TRUE);
    $storage = $this->container->get('entity_type.manager')->getStorage('media');
    $this->assertInstanceOf(RevisionableStorageInterface::class, $storage);

    $storage->deleteRevision($first_revision_id);
    $this->assertFileKept($first);

    $storage->deleteRevision($second_revision_id);
    $this->assertFileRemoved($first);
    $this->assertFileKept($second);
  }

  /**
   * Tests that a replaced file is kept only for a previous revision.
   */
  public function testReplaceFile(): void {
    // A new revision keeps the file of the previous revision.
    $original = $this->createFile(PackageAccessHook::DIRECTORY . 'revision-original.zip');
    $replacement = $this->createFile(PackageAccessHook::DIRECTORY . 'revision-replacement.zip');
    $this->replaceFile($this->createPackage($original), $replacement, TRUE);

    $this->assertFileKept($replacement);
    $this->assertFileKept($original);

    // The same revision deletes the replaced file.
    $original = $this->createFile(PackageAccessHook::DIRECTORY . 'same-original.zip');
    $replacement = $this->createFile(PackageAccessHook::DIRECTORY . 'same-replacement.zip');
    $this->replaceFile($this->createPackage($original), $replacement, FALSE);

    $this->assertFileKept($replacement);
    $this->assertFileRemoved($original);
  }

  /**
   * Tests that media of another bundle keeps its files.
   */
  public function testOtherBundleUnaffected(): void {
    // Prepare.
    $document_type = $this->createMediaType('file', ['id' => 'document', 'label' => 'Document']);
    $document_field = $this->sourceFieldName($document_type);
    $original = $this->createFile('public://documents/original.txt');
    $replacement = $this->createFile('public://documents/replacement.txt');
    $document = Media::create(['bundle' => 'document', 'name' => '[TEST] Document', $document_field => $original->id(), 'uid' => 1]);
    $document->save();
    $first_revision_id = $document->getRevisionId();
    $storage = $this->container->get('entity_type.manager')->getStorage('media');
    $this->assertInstanceOf(RevisionableStorageInterface::class, $storage);

    // Act.
    $document->setNewRevision();
    $document->save();
    $document->set($document_field, $replacement->id());
    $document->setNewRevision(FALSE);
    $document->save();
    $storage->deleteRevision($first_revision_id);
    $document->delete();

    // Assert.
    $this->assertFileKept($original);
    $this->assertFileKept($replacement);
  }

  /**
   * Saves the package holding another file.
   */
  protected function replaceFile(MediaInterface $package, FileInterface $file, bool $new_revision): void {
    $package->set($this->packageField, $file->id());
    $package->setNewRevision($new_revision);
    $package->save();
  }

  /**
   * Asserts that the file record and its stored file exist.
   */
  protected function assertFileKept(FileInterface $file): void {
    $this->assertInstanceOf(FileInterface::class, File::load($file->id()));
    $this->assertFileExists($file->getFileUri());
  }

  /**
   * Asserts that the file record and its stored file are gone.
   */
  protected function assertFileRemoved(FileInterface $file): void {
    $this->assertNull(File::load($file->id()));
    $this->assertFileDoesNotExist($file->getFileUri());
  }

}
