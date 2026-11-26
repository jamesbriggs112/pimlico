<?php

/**
 * @file
 * Theme and preprocess functions for views.
 *
 * Views can't build a filter bar of links from a taxonomy, or place an area
 * between rows of results, so the listing pages get those here.
 */

declare(strict_types=1);

use Drupal\Core\Cache\CacheableMetadata;
use Drupal\Core\Url;
use Drupal\pimlico_brands\BrandGroups;
use Drupal\pimlico_search\Hook\ListingSearchHooks;

/**
 * Listing pages that render their own title band and filters.
 *
 * @return array
 *   Settings keyed by "view_id:display_id".
 */
function _pimlico_listings(): array {
  return [
    // Every top-level Brand Category but Food & Drink (pimlico_brands), by
    // term ID; Food & Drink is on Dine.
    'brands:page_brands' => [
      'groups' => TRUE,
      'param' => 'category',
      'align' => 'center',
      'label' => t('Filter brands by category'),
      'search' => [
        'title' => t('Search brands'),
        'trigger_label' => t('Search brands'),
        'label' => t('Search brands'),
        'placeholder' => t('Brand name, category or what they sell'),
        'helper' => t('Search by brand name, category or what they sell. Results show brands only.'),
        'results' => 'brands',
      ],
    ],
    'brands:page_dine' => [
      'dine' => TRUE,
      'param' => 'category',
      'align' => 'center',
      'label' => t('Filter places to eat and drink'),
      'search' => [
        'title' => t('Search Dine'),
        'trigger_label' => t('Search places to eat and drink'),
        'label' => t('Search places to eat and drink'),
        'placeholder' => t('Name, cuisine or type of place'),
        'helper' => t('Search by name, cuisine or type of place. Results show places to eat and drink only.'),
        'results' => 'dine',
      ],
    ],
    'news:page_news' => [
      'types' => _pimlico_story_types(),
      'param' => 'type',
      'align' => 'center',
      'label' => t('Filter stories by type'),
    ],
  ];
}

/**
 * Implements hook_preprocess_HOOK() for views_view.
 */
function pimlico_preprocess_views_view(array &$variables): void {
  $view = $variables['view'];
  $key = $view->id() . ':' . $view->current_display;
  if ($key === 'search:page_search') {
    _pimlico_preprocess_search_page($variables);
    return;
  }
  $listings = _pimlico_listings();
  if (!isset($listings[$key])) {
    return;
  }
  $config = $listings[$key];
  $param = $config['param'];
  $cache = CacheableMetadata::createFromRenderArray($variables);
  $cache->addCacheContexts(['url.query_args:' . $param]);

  $current = (string) \Drupal::request()->query->get($param, '');
  // A search (?q=) stays in place when a filter is chosen, so the filters
  // narrow the results.
  $keys = isset($config['search']) ? ListingSearchHooks::keys($view) : '';
  $link = fn(array $query = []) => Url::fromRoute('<current>', [], ['query' => $query + ($keys !== '' ? ['q' => $keys] : [])])->toString();
  $items = [
    [
      'text' => (string) t('All'),
      'url' => $link(),
      'active' => $current === '' || $current === 'All',
    ],
  ];

  if (!empty($config['groups'])) {
    foreach (\Drupal::service(BrandGroups::class)->labels() as $tid => $label) {
      $items[] = [
        'text' => $label,
        'url' => $link([$param => $tid]),
        'active' => $current === (string) $tid,
      ];
    }
  }
  elseif (isset($config['types'])) {
    foreach ($config['types'] as $type => $label) {
      $items[] = [
        'text' => (string) $label,
        'url' => $link([$param => $type]),
        'active' => $current === $type,
      ];
    }
  }
  elseif (!empty($config['dine'])) {
    $food = \Drupal::service(BrandGroups::class)->dineCategory();
    $storage = \Drupal::entityTypeManager()->getStorage('taxonomy_term');
    foreach ($food ? $storage->loadTree('brand_category', (int) $food->id(), 1, TRUE) : [] as $term) {
      $items[] = [
        'text' => $term->label(),
        'url' => $link([$param => $term->id()]),
        'active' => $current === (string) $term->id(),
      ];
    }
  }
  if (!empty($config['groups']) || !empty($config['dine'])) {
    $cache->addCacheTags(['taxonomy_term_list:brand_category']);
  }

  $variables['listing'] = [
    'filters' => $items,
    'align' => $config['align'],
    'label' => (string) $config['label'],
  ];
  if (isset($config['search'])) {
    $cache->addCacheContexts(['url.query_args:q']);
    $variables['listing']['search'] = _pimlico_listing_search($view, $config['search'], $keys);
  }
  $cache->applyTo($variables);
}

/**
 * Builds the search modal props and the results summary for a listing.
 *
 * @param \Drupal\views\ViewExecutable $view
 *   The Brands or Dine listing.
 * @param array $settings
 *   The listing's search settings from _pimlico_listings().
 * @param string $keys
 *   The current search, or ''.
 *
 * @return array
 *   'modal' (pimlico:search_modal props) and, while searching, 'summary'
 *   (the count line) and 'clear_url'.
 */
function _pimlico_listing_search($view, array $settings, string $keys): array {
  // Clear search keeps the category filter, if one is chosen.
  $category = \Drupal::request()->query->get('category');
  $clear = Url::fromRoute('<current>', [], ['query' => is_string($category) && $category !== '' ? ['category' => $category] : []]);
  $search = [
    'modal' => [
      'id' => 'search-' . $settings['results'],
      'title' => (string) $settings['title'],
      'trigger_label' => (string) $settings['trigger_label'],
      'label' => (string) $settings['label'],
      'placeholder' => (string) $settings['placeholder'],
      'helper' => (string) $settings['helper'],
      'action' => $clear->setOption('query', [])->toString(),
      'query' => $keys,
    ],
    'keys' => $keys,
  ];
  if ($keys === '') {
    return $search;
  }
  $count = (int) $view->total_rows;
  $search['count'] = $count;
  $search['clear_url'] = $clear->setOption('query', is_string($category) && $category !== '' ? ['category' => $category] : [])->toString();
  $args = ['@count' => $count, '%keys' => $keys, '@keys' => $keys];
  if ($settings['results'] === 'dine') {
    $search['summary'] = $count
      ? \Drupal::translation()->formatPlural($count, '1 place matches ‘@keys’', '@count places match ‘@keys’', $args)
      : t('No places to eat and drink match ‘@keys’', $args);
  }
  else {
    $search['summary'] = $count
      ? \Drupal::translation()->formatPlural($count, '1 brand matches ‘@keys’', '@count brands match ‘@keys’', $args)
      : t('No brands match ‘@keys’', $args);
  }
  return $search;
}

/**
 * Implements hook_preprocess_HOOK() for views_view_unformatted.
 *
 * The Brands page shows its footer area (the promo block) after the sixth
 * card, as a full-width band, instead of after the results.
 */
function pimlico_preprocess_views_view_unformatted(array &$variables): void {
  $view = $variables['view'];
  // No promo band among search results.
  if ($view->id() === 'brands' && $view->current_display === 'page_brands' && ListingSearchHooks::keys($view) === '') {
    $variables['promo'] = _pimlico_promo_band($view->display_handler->getHandlers('footer')['entity_block_content'] ?? NULL);
    $variables['promo_after'] = 6;
  }
}

/**
 * Builds the promo band from the block content in a view's footer.
 *
 * Block content rendered as an entity has no template of its own, so the
 * block-content--promo template (used when it's placed as a block) never
 * applies here; this maps the block's fields onto pimlico:promo_band.
 *
 * @param object|null $area
 *   The view's "Rendered entity" area handler, if there is one.
 */
function _pimlico_promo_band(?object $area): array {
  $target = $area->options['target'] ?? '';
  if (!$target) {
    return [];
  }
  $storage = \Drupal::entityTypeManager()->getStorage('block_content');
  $block = current($storage->loadByProperties(['uuid' => $target])) ?: $storage->load($target);
  if (!$block) {
    return [];
  }
  $access = $block->access('view', NULL, TRUE);
  $cache = CacheableMetadata::createFromObject($block)->addCacheableDependency($access);
  if (!$access->isAllowed()) {
    $build = [];
    $cache->applyTo($build);
    return $build;
  }
  $link = $block->get('field_link')->first();
  $url = $link?->getUrl()->toString(TRUE);
  $build = [
    '#type' => 'component',
    '#component' => 'pimlico:promo_band',
    '#props' => [
      'eyebrow' => (string) $block->get('field_eyebrow')->value,
      'heading' => (string) $block->get('field_heading')->value,
      'link_text' => $link ? (string) $link->title : '',
      'link_url' => $url ? $url->getGeneratedUrl() : '',
    ],
    '#slots' => [
      'text' => $block->get('field_text')->view(['label' => 'hidden']),
      'image' => $block->get('field_image')->view([
        'label' => 'hidden',
        'type' => 'entity_reference_entity_view',
        'settings' => ['view_mode' => 'full'],
      ]),
    ],
  ];
  if ($url) {
    $cache->addCacheableDependency($url);
  }
  $cache->applyTo($build);
  return $build;
}
