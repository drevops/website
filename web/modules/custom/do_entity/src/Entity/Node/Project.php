<?php

declare(strict_types=1);

namespace Drupal\do_entity\Entity\Node;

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
use Drupal\node\NodeInterface as UpstreamNodeInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Bundle class for the 'Project' content type.
 */
#[Bundle(
  entityType: 'node',
  bundle: self::BUNDLE,
)]
class Project extends AbstractNode implements
  BannerFieldInterface,
  BannerContentFieldInterface,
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

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'project';

  /**
   * Gets the client.
   *
   * @return string|null
   *   The client, or NULL when the field is empty.
   */
  public function getClient(): ?string {
    return $this->getFieldString('field_do_n_client');
  }

  /**
   * Sets the client.
   *
   * @param string|null $value
   *   The client, or NULL to empty the field.
   */
  public function setClient(?string $value): static {
    $this->set('field_do_n_client', $value);

    return $this;
  }

  /**
   * Gets the delivery period.
   *
   * @return string|null
   *   The delivery period, or NULL when the field is empty.
   */
  public function getDeliveredAt(): ?string {
    return $this->getFieldString('field_do_n_delivered_at');
  }

  /**
   * Sets the delivery period.
   *
   * @param string|null $value
   *   The delivery period, or NULL to empty the field.
   */
  public function setDeliveredAt(?string $value): static {
    $this->set('field_do_n_delivered_at', $value);

    return $this;
  }

  /**
   * Gets the live site link.
   *
   * @return \Drupal\link\LinkItemInterface|null
   *   The live site link, or NULL when the field is empty.
   */
  public function getLiveUrl(): ?LinkItemInterface {
    return $this->getFieldLinks('field_do_n_live_url')[0] ?? NULL;
  }

  /**
   * Sets the live site link.
   *
   * @param string $uri
   *   The link URI.
   * @param string $title
   *   The link text.
   */
  public function setLiveUrl(string $uri, string $title = ''): static {
    $this->set('field_do_n_live_url', ['uri' => $uri, 'title' => $title]);

    return $this;
  }

  /**
   * Gets the open source contribution links.
   *
   * @return \Drupal\link\LinkItemInterface[]
   *   The open source contribution links, in field order.
   */
  public function getOssContributions(): array {
    return $this->getFieldLinks('field_do_n_oss_contributions');
  }

  /**
   * Sets the open source contribution links.
   *
   * @param array<int, array{uri: string, title?: string}> $values
   *   The links, each with a URI and optional title.
   */
  public function setOssContributions(array $values): static {
    $this->set('field_do_n_oss_contributions', array_values($values));

    return $this;
  }

  /**
   * Gets the stored key of the project status.
   *
   * @return string|null
   *   The allowed-value key, or NULL when the field is empty.
   */
  public function getProjectStatus(): ?string {
    return $this->getFieldString('field_do_n_status');
  }

  /**
   * Gets the label of the project status.
   *
   * @return string|null
   *   The label of the stored key, the key itself when it is no longer an
   *   allowed value, or NULL when the field is empty.
   */
  public function getProjectStatusLabel(): ?string {
    $key = $this->getProjectStatus();

    if ($key === NULL) {
      return NULL;
    }

    $allowed = $this->getProjectStatusAllowedValues();

    return (string) ($allowed[$key] ?? $key);
  }

  /**
   * Sets the project status.
   *
   * @param string|null $value
   *   The allowed-value key, or NULL to empty the field.
   */
  public function setProjectStatus(?string $value): static {
    $this->set('field_do_n_status', $value);

    return $this;
  }

  /**
   * Gets the allowed values of the project status, keyed by stored key.
   *
   * @return array<string, string|\Stringable>
   *   The labels, keyed by allowed-value key.
   *
   * @codeCoverageIgnore
   */
  protected function getProjectStatusAllowedValues(): array {
    return options_allowed_values($this->get('field_do_n_status')->getFieldDefinition()->getFieldStorageDefinition(), $this);
  }

  /**
   * Gets the roles.
   *
   * @return string[]
   *   The roles, empty when the field is empty.
   */
  public function getRoles(): array {
    return $this->getFieldStrings('field_do_n_role');
  }

  /**
   * Sets the roles.
   *
   * @param string[] $values
   *   The roles.
   */
  public function setRoles(array $values): static {
    $this->set('field_do_n_role', array_values($values));

    return $this;
  }

  /**
   * Gets the sector.
   *
   * @return \Drupal\taxonomy\TermInterface|null
   *   The sector, or NULL when the field is empty or the entity is gone.
   */
  public function getSector(): ?TermInterface {
    $entity = $this->getFieldReferencedEntity('field_do_n_sector');

    return $entity instanceof TermInterface ? $entity : NULL;
  }

  /**
   * Sets the sector.
   *
   * @param \Drupal\taxonomy\TermInterface|null $value
   *   The sector, or NULL to empty the field.
   */
  public function setSector(?TermInterface $value): static {
    $this->set('field_do_n_sector', $value);

    return $this;
  }

  /**
   * Gets the services.
   *
   * @return \Drupal\node\NodeInterface[]
   *   The services, keyed by field delta.
   */
  public function getServices(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_services'), static fn(mixed $entity): bool => $entity instanceof UpstreamNodeInterface);
  }

  /**
   * Sets the services.
   *
   * @param \Drupal\node\NodeInterface[] $values
   *   The services.
   */
  public function setServices(array $values): static {
    $this->set('field_do_n_services', array_values($values));

    return $this;
  }

  /**
   * Gets the technologies.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The technologies, keyed by field delta.
   */
  public function getTechnologies(): array {
    return array_filter($this->getFieldReferencedEntities('field_do_n_technologies'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * Sets the technologies.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The technologies.
   */
  public function setTechnologies(array $values): static {
    $this->set('field_do_n_technologies', array_values($values));

    return $this;
  }

  /**
   * Gets the year.
   *
   * @return int|null
   *   The year, or NULL when the field is empty.
   */
  public function getYear(): ?int {
    return $this->getFieldInteger('field_do_n_year');
  }

  /**
   * Sets the year.
   *
   * @param int|null $value
   *   The year, or NULL to empty the field.
   */
  public function setYear(?int $value): static {
    $this->set('field_do_n_year', $value);

    return $this;
  }

}
