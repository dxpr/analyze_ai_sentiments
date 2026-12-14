<?php

/**
 * @file
 * Provide views data for analyze_ai_sentiments.module.
 */

use Drupal\Core\Hook\Attribute\LegacyHook;
use Drupal\analyze_ai_sentiments\Hook\AnalyzeAiSentimentsViewsHooks;

/**
 * Implements hook_views_data().
 */
#[LegacyHook]
function analyze_ai_sentiments_views_data() {
  return \Drupal::service(AnalyzeAiSentimentsViewsHooks::class)->viewsData();
}
