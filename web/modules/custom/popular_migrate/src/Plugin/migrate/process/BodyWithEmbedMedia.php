<?php

namespace Drupal\popular_migrate\Plugin\migrate\process;

use Drupal\migrate\Annotation\MigrateProcessPlugin;
use Symfony\Component\DependencyInjection\ContainerInterface;
use Drupal\Core\Plugin\ContainerFactoryPluginInterface;
use Drupal\migrate\MigrateExecutableInterface;
use Drupal\migrate\ProcessPluginBase;
use Drupal\migrate\Row;

/**
 * Converts the media embed from D7 to D10 media embed in body
 *
 * @MigrateProcessPlugin(
 *   id = "body_with_embed_media"
 * )
 */
class BodyWithEmbedMedia extends ProcessPluginBase implements ContainerFactoryPluginInterface {
  public function __construct(
    array $configuration,
    $plugin_id,
    $plugin_definition,
    public $entity_type_manager,
    public $file_usage,
  ) {
    parent::__construct($configuration, $plugin_id, $plugin_definition);
  }

  public static function create(ContainerInterface $container, array $configuration, $plugin_id, $plugin_definition): BodyWithEmbedMedia|static {
    return new static (
      $configuration,
      $plugin_id,
      $plugin_definition,
      $container->get('entity_type.manager'),
      $container->get('file.usage'),
    );
  }

  public function transform($value, MigrateExecutableInterface $migrate_executable, Row $row, $destination_property): array {
    $text = $value['value'];
    if (preg_match_all('/\[\[\{"fid":"(\d+)".*?\]\]/m', $text, $matches) > 0) {
      $replacements = [];
      foreach ($matches[1] as $id => $fid) {
        $file = $this->entity_type_manager->getStorage('file')->load($fid);
        $result = $this->file_usage->listUsage($file);
        $media_id = array_keys($result['file']['media'])[0];
        $media = $this->entity_type_manager->getStorage('media')->load($media_id);
        $replacements[$id] = '<drupal-media data-entity-type="media" data-entity-uuid="' . $media->uuid() . '">&nbsp;</drupal-media>';
      }
      $value['value'] = str_replace($matches[0], $replacements, $value['value']);
    }
    return $value;
  }
}
