<?php

namespace Drupal\analyze_ai_sentiments\Hook;

use Drupal\analyze_ai_sentiments\Service\SentimentsStorageService;
use Drupal\Core\Entity\EntityInterface;
use Drupal\Core\Hook\Attribute\Hook;
use Drupal\Core\Link;
use Drupal\Core\Session\AccountInterface;
use Drupal\Core\StringTranslation\StringTranslationTrait;
use Drupal\Core\Url;
use Drupal\views\ViewExecutable;
use Symfony\Component\DependencyInjection\Attribute\Autowire;

/**
 * Hook implementations for analyze_ai_sentiments.
 */
class AnalyzeAiSentimentsHooks {
  use StringTranslationTrait;

  /**
   * Constructs the hook implementations.
   *
   * @param \Drupal\Core\Session\AccountInterface $currentUser
   *   The current user.
   * @param \Drupal\analyze_ai_sentiments\Service\SentimentsStorageService $storage
   *   The storage service.
   */
  public function __construct(
    protected AccountInterface $currentUser,
    #[Autowire(service: 'analyze_ai_sentiments.storage')]
    protected SentimentsStorageService $storage,
  ) {}

  /**
   * Implements hook_views_color_scale_popover_alter().
   */
  #[Hook('views_color_scale_popover_alter')]
  public function viewsColorScalePopoverAlter(array &$content, array $context): void {
    if ($context['view']->storage->get('base_table') !== 'analyze_ai_sentiments_results') {
      return;
    }
    $sentiments_id = $context['row']->analyze_ai_sentiments_results_sentiments_id ?? NULL;
    if (!$sentiments_id) {
      return;
    }
    $sentiment = $this->storage->getSentiment($sentiments_id);
    if (!$sentiment) {
      return;
    }
    $content = [
      '#theme' => 'analyze_gauge',
      '#caption' => $context['field_options']['label'] ?? '',
      '#range_min_label' => $sentiment['min_label'],
      '#range_mid_label' => $sentiment['mid_label'],
      '#range_max_label' => $sentiment['max_label'],
      '#range_min' => $context['min'],
      '#value' => $context['position'],
      '#display_value' => $context['display_value'],
      '#range_max' => $context['max'],
      '#attached' => [
        'library' => [
          'analyze/gauge-popover',
        ],
      ],
    ];
  }

  /**
   * Implements hook_entity_update().
   */
  #[Hook('entity_update')]
  public function entityUpdate(EntityInterface $entity) {
    if (_analyze_ai_sentiments_is_supported_entity($entity)) {
      $this->storage->deleteScores($entity);
    }
  }

  /**
   * Implements hook_entity_delete().
   */
  #[Hook('entity_delete')]
  public function entityDelete(EntityInterface $entity) {
    if (_analyze_ai_sentiments_is_supported_entity($entity)) {
      $this->storage->deleteScores($entity);
    }
  }

  /**
   * Implements hook_views_pre_view().
   */
  #[Hook('views_pre_view')]
  public function viewsPreView(ViewExecutable $view, $display_id, array &$args) {
    // Add settings link to the sentiments analysis view header.
    if ($view->id() === 'ai_sentiments_analysis_results' && $display_id === 'page_1') {
      // Build the settings link if user has permission.
      $current_user = $this->currentUser;
      if ($current_user->hasPermission('administer analyze')) {
        $settings_url = Url::fromRoute('analyze_ai_sentiments.settings');
        if ($settings_url->access()) {
          $link = Link::fromTextAndUrl($this->t('Configure settings'), $settings_url);
          $link = $link->toRenderable();
          $link['#attributes']['class'][] = 'button';
          $link['#attributes']['class'][] = 'button--small';
          $link['#attributes']['class'][] = 'button--primary';
          // Add content before the view using attachment_before as a render
          // array.
          $view->attachment_before = [
            '#type' => 'container',
            '#attributes' => [
              'class' => [
                'form-actions',
                'views-configure-actions',
              ],
            ],
            '#weight' => -10,
            'configure_link' => $link,
            '#attached' => [
              'library' => [
                'system/base',
              ],
            ],
          ];
        }
      }
    }
  }

}
