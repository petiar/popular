<?php

namespace Drupal\popular_migrate\Plugin\migrate\process;

use Drupal\Core\Entity\EntityTypeManager;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\MigrateSkipProcessException;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;
use Symfony\Component\DependencyInjection\ContainerInterface;

/**
 * Provides a str_to_camelcase plugin.
 *
 * Usage:
 *
 * @code
 * process:
 *   bar:
 *     plugin: str_to_camelcase
 *     source: foo
 * @endcode
 *
 * @MigrateProcessPlugin(
 *   id = "str_to_camelcase"
 * )
 *
 * @DCG
 * ContainerFactoryPluginInterface is optional here. If you have no need for
 * external services just remove it and all other stuff except transform()
 * method.
 */
class StrToCamelcase extends ProcessPluginBase implements ContainerFactoryPluginInterface {

  /**
   * The transliteration service.
   *
   * @var EntityTypeManager
   */
  protected EntityTypeManager $entityTypeManager;

  /**
   * Constructs a StrToCamelcase plugin.
   *
   * @param array $configuration
   *   The plugin configuration.
   * @param string $plugin_id
   *   The plugin ID.
   * @param mixed $plugin_definition
   *   The plugin definition.
   * @param \Drupal\Component\Transliteration\TransliterationInterface $transliteration
   *   The transliteration service.
   */
  public function __construct(array $configuration, $plugin_id, $plugin_definition, EntityTypeManager $entity_type_manager) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
    $this->entityTypeManager = $entity_type_manager;
  }

  /**
   * {@inheritdoc}
   */
  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition) {
    return new static(
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager')
    );
  }

  /**
   * {@inheritdoc}
   */
  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property) {
    $term_name = mb_convert_case($value['value'], MB_CASE_TITLE, 'UTF-8');
    /**
     * @var \Drupal\taxonomy\Entity\Term $term
     */
    $term = $this->entityTypeManager
      ->getStorage('taxonomy_term')
      ->loadByProperties([
        'name' => $term_name,
        'vid' => $this->configuration['vid'],
      ]);
    if (!$term) {
      return [
        'value' => $term_name,
        'format' => $value['format'],
      ];
    }
    else {
      throw new MigrateSkipProcessException('Taxonomy term exists.');
    }
  }

}
