<?php

/**
 * @file
 * Deploy hooks for Pimlico Admin: one-off changes to the site's pages.
 *
 * These run after configuration import in `drush deploy`, so they can use
 * field values and fields that the same release adds in config.
 */

declare(strict_types=1);

use Drupal\node\NodeInterface;
use Drupal\pimlico_sections\AutoSections;

/**
 * Design round 3: dark sections, Visit without "Find Pimlico Road".
 *
 * Sets the Dark background (new in this release's config) on Visit "Getting
 * here", Contact "Enquiry routes" and About "Area story"; removes the Visit
 * "Find Pimlico Road" band, which the Figma design dropped; and shows Brand
 * intros on Newson's Yard "Resident brands" (a field new in this release).
 * Pages are found by path alias and sections by type, since each page has
 * one section of that type. A page or section that isn't there (renamed or
 * already changed by an editor) is skipped and reported.
 */
function pimlico_admin_deploy_design_round_3_sections(): string {
  $changes = [
    '/visit' => [
      'info_rows' => ['field_background' => 'dark'],
      'info_band' => NULL,
    ],
    '/contact' => ['info_rows' => ['field_background' => 'dark']],
    '/about' => ['split_text' => ['field_background' => 'dark']],
    '/newsons-yard' => ['content_grid' => ['field_show_summaries' => TRUE]],
  ];
  $report = [];
  foreach ($changes as $alias => $sections) {
    $node = _pimlico_admin_page_by_alias($alias);
    if (!$node) {
      $report[] = "$alias: no page, skipped";
      continue;
    }
    $kept = [];
    $done = [];
    foreach ($node->get('field_sections')->referencedEntities() as $section) {
      $bundle = $section->bundle();
      if (!array_key_exists($bundle, $sections)) {
        $kept[] = $section;
        continue;
      }
      if ($sections[$bundle] === NULL) {
        $done[] = "removed $bundle";
        continue;
      }
      foreach ($sections[$bundle] as $field => $value) {
        $section->set($field, $value);
      }
      // Saved here as a new revision: the page's own save only saves a
      // section when its list of sections changes.
      $section->setNewRevision(TRUE);
      $section->save();
      $kept[] = $section;
      $done[] = "updated $bundle";
    }
    if (!$done) {
      $report[] = "$alias: no matching sections, skipped";
      continue;
    }
    $node->set('field_sections', $kept);
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Design round 3: dark sections and section changes (pimlico_admin deploy hook).');
    if ($node->hasField('moderation_state')) {
      $node->set('moderation_state', 'published');
    }
    $node->save();
    $report[] = "$alias: " . implode(', ', $done);
  }
  return implode('; ', $report) . '.';
}

/**
 * Brands and Stories end with their auto section.
 *
 * Similar brands (Brands) and Related (Articles and Press articles) were
 * printed by the page templates until this release, which removes them
 * there and makes them sections (pimlico_sections' AutoSections). This
 * appends the section to every existing Brand and Story, so each page looks
 * as it did: a closing auto section still prints after "Find the showroom"
 * or the credits.
 *
 * A deploy hook, not a post-update: the section types are new in this
 * release's configuration, and `drush deploy` runs post-updates before the
 * configuration import and deploy hooks after it. Re-runnable: a node that
 * already has its auto section anywhere is skipped. Each page is saved as a
 * new revision of its current one; an unpublished draft newer than that
 * isn't changed, and is reported, so whoever publishes it can add the
 * section.
 */
function pimlico_admin_deploy_auto_sections(array &$sandbox): string {
  $storage = \Drupal::entityTypeManager()->getStorage('node');
  $auto = \Drupal::service(AutoSections::class);

  if (!isset($sandbox['ids'])) {
    $sandbox['ids'] = array_values($storage->getQuery()
      ->accessCheck(FALSE)
      ->condition('type', array_keys(AutoSections::TYPES), 'IN')
      ->sort('nid')
      ->execute());
    $sandbox['total'] = count($sandbox['ids']);
    $sandbox['added'] = [];
    $sandbox['drafts'] = [];
  }

  foreach ($storage->loadMultiple(array_splice($sandbox['ids'], 0, 20)) as $node) {
    if (!$auto->append($node)) {
      continue;
    }
    if ((int) $storage->getLatestRevisionId($node->id()) !== (int) $node->getRevisionId()) {
      $sandbox['drafts'][] = $node->id();
    }
    $node->setNewRevision(TRUE);
    $node->setRevisionLogMessage('Similar brands or Related is now a section (pimlico_admin_deploy_auto_sections).');
    $node->setSyncing(TRUE);
    $node->save();
    $sandbox['added'][$node->bundle()] = ($sandbox['added'][$node->bundle()] ?? 0) + 1;
  }

  $sandbox['#finished'] = $sandbox['ids'] && $sandbox['total'] ? 1 - count($sandbox['ids']) / $sandbox['total'] : 1;
  if ($sandbox['ids']) {
    return '';
  }
  $counts = [];
  foreach ($sandbox['added'] as $bundle => $count) {
    $counts[] = "$count $bundle";
  }
  $message = sprintf('Auto sections added to %s of %d Brands and Stories.', $counts ? implode(', ', $counts) : 'none', $sandbox['total']);
  if ($sandbox['drafts']) {
    $message .= ' These have an unpublished draft newer than the published page, which doesn\'t have the section; add it before publishing: node ' . implode(', ', $sandbox['drafts']) . '.';
  }
  return $message;
}

/**
 * Returns the page node at a path alias, or NULL.
 */
function _pimlico_admin_page_by_alias(string $alias): ?NodeInterface {
  $path = \Drupal::service('path_alias.manager')->getPathByAlias($alias);
  if (!preg_match('#^/node/(\d+)$#', $path, $matches)) {
    return NULL;
  }
  $node = \Drupal::entityTypeManager()->getStorage('node')->load($matches[1]);
  return $node instanceof NodeInterface && $node->bundle() === 'page' ? $node : NULL;
}

/**
 * Accessibility review, 25 November 2026: alt text and a dead brand link.
 *
 * Nine sample images had alt text made from their file names ("Gallery 1
 * landscape"). This gives them placeholder descriptions of what they show,
 * which editors should check and refine in the media library. An image is
 * only changed while it still has the file-name alt, so an editor's own
 * text is kept.
 *
 * "Lighting a Georgian house" featured a brand that has since been deleted,
 * so its "Explore the featured brand" button went to a missing page. It now
 * features CTO Lighting, unless an editor has already chosen another brand.
 */
function pimlico_admin_deploy_accessibility_alt_text(): string {
  $alts = [
    'gallery-1-landscape.jpg' => [
      'Gallery 1 landscape',
      'Georgian brick terrace on Pimlico Road with black and white shopfronts and clipped box in pots along the pavement',
    ],
    'gallery-5-landscape.jpg' => [
      'Gallery 5 landscape',
      'A row of Pimlico Road shopfronts below brick and red-brick townhouses, with a woman walking past',
    ],
    'hero-street.jpg' => [
      'Hero street',
      'Two people seen from behind walking along the street, one in a yellow coat and one in a striped jumper',
    ],
    'intro-daylesford-terrace.jpg' => [
      'Intro daylesford terrace',
      'People eating at tables on the leafy terrace outside Daylesford Organic',
    ],
    'intro-ebury-street-corner.jpg' => [
      'Intro ebury street corner',
      'The corner of Ebury Street, with green awnings, a French flag and a church spire beyond',
    ],
    'newsons-yard-band.jpg' => [
      'Newsons yard band',
      'The covered passage into Newson’s Yard, lined with lit showrooms and a sign listing the makers',
    ],
    'story-1.jpg' => [
      'Story 1',
      'The Sibyl Colefax & John Fowler shopfront on a red-brick terrace, with hanging baskets and plants by the door',
    ],
    'story-3.jpg' => [
      'Story 3',
      'Diners at tables under green awnings outside a restaurant on Pimlico Road',
    ],
    'visit-banner-street-spire.jpg' => [
      'Visit banner street spire',
      'Pimlico Road in spring, with trees in blossom, red-brick houses and a church spire at the end of the street',
    ],
  ];
  $done = [];
  $files = \Drupal::entityTypeManager()->getStorage('file');
  $media_storage = \Drupal::entityTypeManager()->getStorage('media');
  foreach ($alts as $filename => [$old, $new]) {
    foreach ($files->loadByProperties(['uri' => 'public://samples/' . $filename]) as $file) {
      foreach ($media_storage->loadByProperties(['bundle' => 'image', 'field_media_image' => $file->id()]) as $media) {
        $item = $media->get('field_media_image')->first();
        if ($item && $item->get('alt')->getValue() === $old) {
          $item->set('alt', $new);
          $media->save();
          $done[] = $filename;
        }
      }
    }
  }
  $message = sprintf('Alt text updated on %d images.', count($done));

  $path = \Drupal::service('path_alias.manager')->getPathByAlias('/news/lighting-georgian-house');
  $nodes = \Drupal::entityTypeManager()->getStorage('node');
  $article = preg_match('#^/node/(\d+)$#', $path, $matches) ? $nodes->load($matches[1]) : NULL;
  if ($article instanceof NodeInterface && $article->hasField('field_featured_brand')) {
    $field = $article->get('field_featured_brand');
    if (!$field->isEmpty() && !$field->entity) {
      $brand = current($nodes->loadByProperties(['type' => 'brand', 'title' => 'CTO Lighting']));
      $field->setValue($brand ? ['target_id' => $brand->id()] : []);
      $article->setNewRevision();
      $article->setRevisionLogMessage('The featured brand had been deleted (pimlico_admin_deploy_accessibility_alt_text).');
      $article->save();
      $message .= $brand ? ' "Lighting a Georgian house" now features CTO Lighting.' : ' "Lighting a Georgian house" no longer features a deleted brand.';
    }
  }
  return $message;
}
