<?php

declare(strict_types=1);

namespace Drupal\ct_entity\Entity\Paragraph;

use Drupal\bundle_class_generator\Attribute\ReadsField;
use Drupal\ct_entity\Entity\ThemeFieldInterface;
use Drupal\ct_entity\Entity\VerticalSpacingFieldInterface;
use Drupal\taxonomy\TermInterface;

/**
 * Bundle class for the 'Automated list' paragraphs type.
 *
 * @generated bundle_class_generator
 */
class AutomatedList extends AbstractParagraph implements
  BackgroundFieldInterface,
  ContentFieldInterface,
  ListDisplayFieldInterface,
  ThemeFieldInterface,
  TitleFieldInterface,
  VerticalSpacingFieldInterface {

  use BackgroundFieldTrait;
  use ContentFieldTrait;
  use ListDisplayFieldTrait;
  use ThemeFieldTrait;
  use TitleFieldTrait;
  use VerticalSpacingFieldTrait;

  /**
   * {@inheritdoc}
   */
  public const string BUNDLE = 'civictheme_automated_list';

  /**
   * Gets the 'Content type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_content_type')]
  public function getListContentType(): ?string {
    return $this->getFieldString('field_c_p_list_content_type');
  }

  /**
   * Sets the 'Content type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_content_type')]
  public function setListContentType(?string $value): static {
    $this->set('field_c_p_list_content_type', $value);

    return $this;
  }

  /**
   * Gets the 'Exposed filters' values.
   *
   * @return string[]
   *   The values, in field order.
   */
  #[ReadsField('field_c_p_list_filters_exp')]
  public function getListFiltersExp(): array {
    return $this->getFieldStrings('field_c_p_list_filters_exp');
  }

  /**
   * Sets the 'Exposed filters' values.
   *
   * @param string[] $values
   *   The values.
   */
  #[ReadsField('field_c_p_list_filters_exp')]
  public function setListFiltersExp(array $values): static {
    $this->set('field_c_p_list_filters_exp', array_values($values));

    return $this;
  }

  /**
   * Gets the 'Item theme' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_item_theme')]
  public function getListItemTheme(): ?string {
    return $this->getFieldString('field_c_p_list_item_theme');
  }

  /**
   * Sets the 'Item theme' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_item_theme')]
  public function setListItemTheme(?string $value): static {
    $this->set('field_c_p_list_item_theme', $value);

    return $this;
  }

  /**
   * Gets the 'Display items as' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_item_view_as')]
  public function getListItemViewAs(): ?string {
    return $this->getFieldString('field_c_p_list_item_view_as');
  }

  /**
   * Sets the 'Display items as' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_item_view_as')]
  public function setListItemViewAs(?string $value): static {
    $this->set('field_c_p_list_item_view_as', $value);

    return $this;
  }

  /**
   * Gets the 'Limit' value.
   *
   * @return int|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_limit')]
  public function getListLimit(): ?int {
    return $this->getFieldInteger('field_c_p_list_limit');
  }

  /**
   * Sets the 'Limit' value.
   *
   * @param int|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_limit')]
  public function setListLimit(?int $value): static {
    $this->set('field_c_p_list_limit', $value);

    return $this;
  }

  /**
   * Gets the 'Limit type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_limit_type')]
  public function getListLimitType(): ?string {
    return $this->getFieldString('field_c_p_list_limit_type');
  }

  /**
   * Sets the 'Limit type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_limit_type')]
  public function setListLimitType(?string $value): static {
    $this->set('field_c_p_list_limit_type', $value);

    return $this;
  }

  /**
   * Gets the entities 'Site sections' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_p_list_site_sections')]
  public function getListSiteSections(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_list_site_sections'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * Gets the IDs of the entities 'Site sections' references.
   *
   * @return int[]
   *   The target IDs, in field order, without loading the entities.
   */
  #[ReadsField('field_c_p_list_site_sections')]
  public function getListSiteSectionIds(): array {
    return $this->getFieldTargetIds('field_c_p_list_site_sections');
  }

  /**
   * Sets the entities 'Site sections' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_p_list_site_sections')]
  public function setListSiteSections(array $values): static {
    $this->set('field_c_p_list_site_sections', array_values($values));

    return $this;
  }

  /**
   * Gets the entities 'Topics' references.
   *
   * @return \Drupal\taxonomy\TermInterface[]
   *   The entities, keyed by field delta.
   */
  #[ReadsField('field_c_p_list_topics')]
  public function getListTopics(): array {
    return array_filter($this->getFieldReferencedEntities('field_c_p_list_topics'), static fn(mixed $entity): bool => $entity instanceof TermInterface);
  }

  /**
   * Gets the IDs of the entities 'Topics' references.
   *
   * @return int[]
   *   The target IDs, in field order, without loading the entities.
   */
  #[ReadsField('field_c_p_list_topics')]
  public function getListTopicIds(): array {
    return $this->getFieldTargetIds('field_c_p_list_topics');
  }

  /**
   * Sets the entities 'Topics' references.
   *
   * @param \Drupal\taxonomy\TermInterface[] $values
   *   The entities.
   */
  #[ReadsField('field_c_p_list_topics')]
  public function setListTopics(array $values): static {
    $this->set('field_c_p_list_topics', array_values($values));

    return $this;
  }

  /**
   * Gets the 'List type' value.
   *
   * @return string|null
   *   The value, or NULL when the field is empty.
   */
  #[ReadsField('field_c_p_list_type')]
  public function getListType(): ?string {
    return $this->getFieldString('field_c_p_list_type');
  }

  /**
   * Sets the 'List type' value.
   *
   * @param string|null $value
   *   The value, or NULL to empty the field.
   */
  #[ReadsField('field_c_p_list_type')]
  public function setListType(?string $value): static {
    $this->set('field_c_p_list_type', $value);

    return $this;
  }

}
