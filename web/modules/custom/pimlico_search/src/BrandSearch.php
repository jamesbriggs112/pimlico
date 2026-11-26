<?php

declare(strict_types=1);

namespace Drupal\pimlico_search;

use Drupal\Core\Entity\EntityTypeManagerInterface;
use Drupal\search_api\Entity\Index;
use Drupal\search_api\ParseMode\ParseModePluginManager;
use Drupal\search_api\Query\QueryInterface;

/**
 * Searches the Brands or the Dine listing (design round 4, V02).
 *
 * Results come from the "content" Search API index, limited to one search
 * group, so the title, category and the rendered page (description and
 * sections) all match. The database server matches partial words. When the
 * words match nothing, each one is swapped for the closest word in the
 * brand names and categories (minor misspellings: "antiqes", "lightng")
 * and the search runs again. Exact name matches rank first, then names that
 * start with the query, then the index's relevance order.
 */
final class BrandSearch {

  /**
   * The most results a listing search returns.
   */
  private const LIMIT = 500;

  public function __construct(
    private readonly EntityTypeManagerInterface $entityTypeManager,
    private readonly ParseModePluginManager $parseModes,
  ) {}

  /**
   * Returns the IDs of the brands that match, best first.
   *
   * @param string $keys
   *   What the visitor typed.
   * @param string $group
   *   The search group: "brands" or "dine".
   *
   * @return int[]
   *   Node IDs, best match first. Empty when nothing matches.
   */
  public function search(string $keys, string $group): array {
    $keys = self::normalise($keys);
    if (mb_strlen($keys) < 2) {
      return [];
    }
    $ids = $this->query($keys, $group);
    if (!$ids) {
      $corrected = $this->correct($keys);
      if ($corrected !== $keys) {
        $ids = $this->query($corrected, $group);
      }
    }
    return $this->rank($ids, $keys);
  }

  /**
   * Trims a query and collapses its spaces.
   */
  public static function normalise(string $keys): string {
    return trim((string) preg_replace('/\s+/u', ' ', $keys));
  }

  /**
   * Runs the index query.
   *
   * @return int[]
   *   Node IDs in relevance order.
   */
  private function query(string $keys, string $group): array {
    $index = Index::load('content');
    if (!$index || !$index->status()) {
      return [];
    }
    $query = $index->query(['limit' => self::LIMIT]);
    $query->setParseMode($this->parseModes->createInstance('terms'));
    $query->keys($keys);
    $query->addCondition('search_group', $group);
    $query->addCondition('status', TRUE);
    $query->sort('search_api_relevance', QueryInterface::SORT_DESC);
    $ids = [];
    foreach ($query->execute()->getResultItems() as $item_id) {
      // Item IDs look like "entity:node/12:en".
      if (preg_match('#^entity:node/(\d+):#', $item_id->getId(), $match)) {
        $ids[(int) $match[1]] = (int) $match[1];
      }
    }
    return array_values($ids);
  }

  /**
   * Swaps each unknown word for the closest word the group uses.
   */
  private function correct(string $keys): string {
    $dictionary = $this->dictionary();
    if (!$dictionary) {
      return $keys;
    }
    $words = [];
    foreach (explode(' ', mb_strtolower($keys)) as $word) {
      if (isset($dictionary[$word]) || mb_strlen($word) < 4) {
        $words[] = $word;
        continue;
      }
      // One edit for short words, two for longer ones.
      $allowed = mb_strlen($word) <= 5 ? 1 : 2;
      $best = $word;
      $best_distance = $allowed + 1;
      foreach (array_keys($dictionary) as $candidate) {
        if (abs(mb_strlen($candidate) - mb_strlen($word)) > $allowed) {
          continue;
        }
        $distance = levenshtein($word, (string) $candidate);
        if ($distance < $best_distance) {
          $best = (string) $candidate;
          $best_distance = $distance;
        }
      }
      $words[] = $best;
    }
    return implode(' ', $words);
  }

  /**
   * The words in the brand names and category names.
   *
   * Brands and Dine share one list: a word from the other listing just
   * finds nothing.
   *
   * @return array<string, true>
   *   Lower-case words, as keys.
   */
  private function dictionary(): array {
    $words = [];
    $add = function (string $text) use (&$words): void {
      foreach (preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text), -1, PREG_SPLIT_NO_EMPTY) as $word) {
        if (mb_strlen($word) >= 3) {
          $words[$word] = TRUE;
        }
      }
    };
    $nodes = $this->entityTypeManager->getStorage('node')->loadByProperties(['type' => 'brand', 'status' => 1]);
    foreach ($nodes as $node) {
      $add((string) $node->label());
      foreach ($node->get('field_brand_category')->referencedEntities() as $term) {
        $add((string) $term->label());
      }
    }
    return $words;
  }

  /**
   * Puts exact name matches first, then names starting with the query.
   *
   * @param int[] $ids
   *   Node IDs in relevance order.
   * @param string $keys
   *   The search, as typed.
   *
   * @return int[]
   *   The same IDs, re-ordered.
   */
  private function rank(array $ids, string $keys): array {
    if (count($ids) < 2) {
      return $ids;
    }
    $needle = mb_strtolower($keys);
    $titles = [];
    foreach ($this->entityTypeManager->getStorage('node')->loadMultiple($ids) as $id => $node) {
      $titles[(int) $id] = mb_strtolower((string) $node->label());
    }
    $score = function (int $id) use ($titles, $needle): int {
      $title = $titles[$id] ?? '';
      return match (TRUE) {
        $title === $needle => 0,
        str_starts_with($title, $needle) => 1,
        default => 2,
      };
    };
    $position = array_flip($ids);
    usort($ids, fn(int $a, int $b) => [$score($a), $position[$a]] <=> [$score($b), $position[$b]]);
    return $ids;
  }

}
