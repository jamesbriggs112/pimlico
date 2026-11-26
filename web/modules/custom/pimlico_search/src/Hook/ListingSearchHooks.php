<?php

declare(strict_types=1);

namespace Drupal\pimlico_search\Hook;

use Drupal\Core\Hook\Attribute\Hook;
use Drupal\pimlico_search\BrandSearch;
use Drupal\views\Plugin\views\query\QueryPluginBase;
use Drupal\views\Plugin\views\query\Sql;
use Drupal\views\ViewExecutable;

/**
 * Narrows the Brands and Dine listings to a search (?q=antiques).
 *
 * The search icon in each listing's filter bar opens a search modal that
 * submits back to the listing with ?q=. The listing keeps its own view,
 * cards, category filter and pager: the matching node IDs, from
 * BrandSearch, limit the view's query and set its order. The category
 * filter (?category=) still applies on top, so it narrows the results.
 */
final class ListingSearchHooks {

  /**
   * Listing displays that can be searched, and their search group.
   */
  public const DISPLAYS = [
    'page_brands' => 'brands',
    'page_dine' => 'dine',
  ];

  public function __construct(
    private readonly BrandSearch $search,
  ) {}

  /**
   * Returns the listing's search query, or '' when there isn't one.
   */
  public static function keys(?ViewExecutable $view = NULL): string {
    if ($view && ($view->id() !== 'brands' || !isset(self::DISPLAYS[$view->current_display]))) {
      return '';
    }
    $keys = \Drupal::request()->query->get('q', '');
    return is_string($keys) ? BrandSearch::normalise($keys) : '';
  }

  /**
   * Implements hook_views_query_alter().
   */
  #[Hook('views_query_alter')]
  public function viewsQueryAlter(ViewExecutable $view, QueryPluginBase $query): void {
    $keys = self::keys($view);
    if ($keys === '' || !$query instanceof Sql) {
      return;
    }
    $ids = $this->search->search($keys, self::DISPLAYS[$view->current_display]);
    $base = $view->storage->get('base_table');
    // No matches: a condition no row meets, so the view shows its empty state.
    $query->addWhere('pimlico_search', $base . '.nid', $ids ?: [0], 'IN');
    if ($ids) {
      // Best match first, in place of the listing's A to Z sort.
      $query->orderby = [];
      $query->addOrderBy(NULL, 'FIELD(' . $base . '.nid, ' . implode(', ', $ids) . ')', 'ASC', 'pimlico_search_rank');
    }
  }

  /**
   * Implements hook_views_pre_render().
   *
   * The results depend on ?q=, so the rendered listing varies by it.
   */
  #[Hook('views_pre_render')]
  public function viewsPreRender(ViewExecutable $view): void {
    if ($view->id() === 'brands' && isset(self::DISPLAYS[$view->current_display])) {
      $view->element['#cache']['contexts'][] = 'url.query_args:q';
    }
  }

}
