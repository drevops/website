<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\Core\Entity\Attribute\Bundle;
use Drupal\ct_entity\Entity\BannerFieldInterface;
use Drupal\ct_entity\Entity\ComponentsFieldInterface;
use Drupal\ct_entity\Entity\Node\AbstractNode;
use Drupal\ct_entity\Entity\Node\BannerContentFieldInterface;
use Drupal\ct_entity\Entity\Node\BannerContentFieldTrait;
use Drupal\ct_entity\Entity\Node\BannerFieldTrait;
use Drupal\ct_entity\Entity\Node\ComponentsFieldTrait;
use Drupal\ct_entity\Entity\Node\HideTagsFieldInterface;
use Drupal\ct_entity\Entity\Node\HideTagsFieldTrait;
use Drupal\ct_entity\Entity\Node\LastUpdatedFieldInterface;
use Drupal\ct_entity\Entity\Node\LastUpdatedFieldTrait;
use Drupal\ct_entity\Entity\Node\PageLayoutFieldInterface;
use Drupal\ct_entity\Entity\Node\PageLayoutFieldTrait;
use Drupal\ct_entity\Entity\Node\SiteSectionFieldInterface;
use Drupal\ct_entity\Entity\Node\SiteSectionFieldTrait;
use Drupal\ct_entity\Entity\Node\SummaryFieldTrait;
use Drupal\ct_entity\Entity\Node\ThumbnailFieldInterface;
use Drupal\ct_entity\Entity\Node\ThumbnailFieldTrait;
use Drupal\ct_entity\Entity\Node\TopicsFieldTrait;
use Drupal\ct_entity\Entity\Node\VerticalSpacingFieldTrait;
use Drupal\ct_entity\Entity\SummaryFieldInterface;
use Drupal\ct_entity\Entity\TopicsFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\link\LinkItemInterface;
use Drupal\node\NodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Bundle class for the 'Project' content type.
 *
 * @generated bundle_class_generator
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Project extends AbstractNode implements
  BannerContentFieldInterface,
  BannerFieldInterface,
  ComponentsFieldInterface,
  HideTagsFieldInterface,
  LastUpdatedFieldInterface,
  PageLayoutFieldInterface,
  SiteSectionFieldInterface,
  SummaryFieldInterface,
  ThumbnailFieldInterface,
  TopicsFieldInterface,
  VerticalSpacingFieldInterface {

  use BannerFieldTrait;
  use BannerContentFieldTrait;
  use ComponentsFieldTrait;
  use HideTagsFieldTrait;
  use LastUpdatedFieldTrait;
  use PageLayoutFieldTrait;
  use SiteSectionFieldTrait;
  use SummaryFieldTrait;
  use ThumbnailFieldTrait;
  use TopicsFieldTrait;
  use VerticalSpacingFieldTrait;
  use ProjectStatusLabelTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'project';

  /**
   * Gets the 'Client' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_do_n_client')]
  public function getClient(): ?string {
    return $this->getFieldString('field_do_n_client');
  }

  /**
   * Sets the 'Client' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_do_n_client')]
  public function setClient(?string $value): static {
    $this->set('field_do_n_client', $value);

    return $this;
  }

  /**
   * Gets the 'Delivered at' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_do_n_delivered_at')]
  public function getDeliveredAt(): ?string {
    return $this->getFieldString('field_do_n_delivered_at');
  }

  /**
   * Sets the 'Delivered at' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_do_n_delivered_at')]
  public function setDeliveredAt(?string $value): static {
    $this->set('field_do_n_delivered_at', $value);

    return $this;
  }

  /**
   * Gets the 'Live site URL' link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The link item, or NULL when the field is empty.
   */
  #[ReadsField('field_do_n_live_url')]
  public function getLiveUrl(): ?LinkItemInterface {
    return $this->getFieldLinks('field_do_n_live_url')[0] ?? NULL;
  }

  /**
   * Sets the 'Live site URL' link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  #[ReadsField('field_do_n_live_url')]
  public function setLiveUrl(string $uri, string $title = ''): static {
    $this->set('field_do_n_live_url', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

  /**
   * Gets the 'Open source contributions' links.
   *
   * @return \Drupal\link\LinkItemInterface[]
   *   The link items, in field order.
   */
  #[ReadsField('field_do_n_oss_contributions')]
  public function getOssContributions(): array {
    return $this->getFieldLinks('field_do_n_oss_contributions');
  }

  /**
   * Sets the 'Open source contributions' links.
   *
   * @param array<int, array{uri: string, title?: string}> $values
   *   The links, each with a URI and optional title.
   */
  #[ReadsField('field_do_n_oss_contributions')]
  public function setOssContributions(array $values): static {
    $this->set('field_do_n_oss_contributions', array_values($values));

    return $this;
  }

  /**
   * Gets the 'Role' values.
   *
   * @return string[]
   *   The values, in field order.
   */
  #[ReadsField('field_do_n_role')]
  public function getRoles(): array {
    return $this->getFieldStrings('field_do_n_role');
  }

  /**
   * Sets the 'Role' values.
   *
   * @param string[] $values
   *   The values.
   */
  #[ReadsField('field_do_n_role')]
  public function setRoles(array $values): static {
    $this->set('field_do_n_role', array_values($values));

    return $this;
  }

  /**
   * Gets the entity 'Sector' references.
   *
   * @return \Drupal\taxonomy\TermInterface|null
   *   The entity, or NULL when the field is empty or the entity is gone.
   */
  #[ReadsField('field_do_n_sector')]
  public function getSector(): ?TermInterface {
    $entity = $this->getFieldReferencedEntity('field_do_n_sector');

    return $entity instanceof TermInterface ? $entity : NULL;
  }

  /**
   * Sets the entity 'Sector' references.
   *
   * @param \Drupal\taxonomy\TermInterface|null $value
   *   The entity, or NULL to empty the field.
   */
  #[ReadsField('field_do_n_sector')]
  public function setSector(?TermInterface $value): static {
    $this->set('field_do_n_sector', $value);

    return $this;
  }

  /**
   * Gets the entities 'Services' references.
   *
   * @return \Drupal\node\NodeInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_do_n_services')]
  public function getServices(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_services'), static fn(mixed $entity): bool => $entity instanceof NodeInterface);
  }

  /**
   * Sets the entities 'Services' references.
   *
   * @param \Drupal\node\NodeInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_do_n_services')]
  public function setServices(array $values): static {
    $this->set('field_do_n_services', array_values($values));

    return $this;
  }

  /**
   * Gets the 'Status' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_do_n_status')]
  public function getProjectStatus(): ?string {
    return $this->getFieldString('field_do_n_status');
  }

  /**
   * Sets the 'Status' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_do_n_status')]
  public function setProjectStatus(?string $value): static {
    $this->set('field_do_n_status', $value);

    return $this;
  }

  /**
   * Gets the entities 'Technologies' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_do_n_technologies')]
  public function getTechnologies(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_technologies'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * Sets the entities 'Technologies' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_do_n_technologies')]
  public function setTechnologies(array $values): static {
    $this->set('field_do_n_technologies', array_values($values));

    return $this;
  }

  /**
   * Gets the 'Year' value.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_do_n_year')]
  public function getYear(): ?int {
    return $this->getFieldInteger('field_do_n_year');
  }

  /**
   * Sets the 'Year' value.
   *
   * @param int|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_do_n_year')]
  public function setYear(?int $value): static {
    $this->set('field_do_n_year', $value);

    return $this;
  }

}
