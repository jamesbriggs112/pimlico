# Pimlico Road: V02 amends for the web build

Round 4 changes, 26 Nov 2026. These sit on top of `docs/design-changes.md` (rounds 2 and 3). Build these after that list.

- **Figma file:** [Pimlico Visuals – V01](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01) (file key `REw9zZENN4OEozQHrt17pD`)
- **Pages to build from:** `01 Desktop · V02` (node `286:2923`) and `02 Mobile · V02` (node `286:5572`). The V01 pages are the previous round and are kept for reference only.
- **Source of truth:** Figma. Read token values from the Figma variables.

## How to use this file (for Claude Code)

1. Connect the Figma MCP server and read each linked node before changing code.
2. Work through the items in order, updating the code and ticking each box as you go.
3. Check each change at desktop (1440) and mobile (390).
4. Ask before changing CMS fields or removing templates.

Prompt to start:

> Read docs/v02-amends.md. For each item, open the linked Figma node with the Figma MCP, compare it to the current build, update the code to match, and tick it off in this file. Ask me before changing CMS fields or removing templates.

Link format: `https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=<id with - instead of :>`

---

## 1. Search: scoped to Brands and Dine, in a modal

Replaces the global search from the previous round.

- [x] **Remove global search.** *Built 26 Nov: the header icon is gone on desktop, mobile, the transparent hero header and the mobile menu; the mobile header is now menu left, logo right (Figma 286:5700). The `search` view is disabled, so `/search` is a 404, and `llms.txt` no longer lists it. The old search templates and `includes/search.inc` are unused but still in the theme, pending your OK to delete them.*
  - Remove the search icon from the site header on every page, desktop and mobile. That includes the transparent header over the Home and Newson's Yard heroes, and the mobile menu.
  - Remove the global Search and Search results pages and their routes.
- [x] **Search icon on Brands and Dine.** *Built: filters now align left from the page margin, with the icon at the right margin (`filter_bar` `search` prop).* A search icon button sits on the right of the filter bar, opposite the category filters.
  - It's a 44 × 44 hit area with a 24px icon.
  - The icon colour is `text/primary`.
  - It needs an accessible name: "Search brands" on Brands, "Search places to eat and drink" on Dine.
  - Desktop: [Brands 286:2985](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-2985) · [Dine 286:3792](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-3792)
- [x] **Search modal** ([desktop: Brands · Search open, 292:2444](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=292-2444)). Clicking the icon opens a modal over the page.
  - **Scrim:** `surface/inverse` at 72% opacity over the whole page, header included.
  - **Panel:** 720px wide, horizontally centred, 80px below the header. Background `tint/linen-30`, 48px padding, 24px gap.
  - **Content, top to bottom:**
    - the title "Search brands" (Heading/S) with a close button on the right
    - the search field (Field component, label visually hidden) with a yellow "Search" button
    - the helper line "Search by brand name, category or what they sell. Results show brands only." (Body/S)
  - **Behaviour:**
    - Focus moves to the input when the modal opens.
    - Enter or the Search button submits.
    - Esc, the close button or a click on the scrim closes it.
    - Focus is trapped inside the modal while it's open, and returns to the search icon when it closes.
    - Use `role="dialog"` with `aria-modal="true"`, labelled by the title.
  - On Dine, the same modal with the title "Search Dine" and a matching helper line.
  - *Built as `pimlico:search_modal` (native `<dialog>`). Flag to design: the Figma panel (292:2495) has no helper line, but this list asks for one, so it's built with the helper under the field. Dine helper: "Search by name, cuisine or type of place. Results show places to eat and drink only."*
- [x] **Scope.** *Built (`BrandSearch`): Search API, one search group per listing, partial words, a closest-word retry for misspellings ("lightng" → 8 lighting brands), exact names first.* Brands search only searches brands; Dine search only searches places to eat and drink.
  - Match on name, category, tags and description.
  - Allow partial words and minor misspellings.
  - Rank exact name matches first.
- [x] **Results state** ([desktop: Brands · Search results, 292:2508](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=292-2508)). Results show on the listing page itself, not a separate page.
  - Under the filter bar is a summary row: "6 brands match 'antiques'" (Body/L) plus a "Clear search" link. The padding is 32px top and the grid margin on the sides.
  - The grid shows only the matching cards.
  - Hide any promo band, such as Food & drink.
  - Show pagination only if there are more than 12 matches.
  - The category filters still work and narrow the search results.
  - Put the query in the URL (for example `?q=antiques`) so results can be shared and survive a refresh.
  - **Clear search** removes the query and returns to the full listing.
  - **No results:** "No brands match 'xyz'", with Clear search and a prompt to try another word. This state isn't designed yet, so flag it to design.
  - *Built: summary row, Clear search (keeps the category), filters keep `?q=`, promo band hidden, pager only past one page. Pagination on Dine stays at 15 a page. No results reads "No brands match ‘xyz’" / "No places to eat and drink match ‘xyz’" and "Try another word, or check the spelling.": flagged to design.*
- [x] **Mobile:** the same behaviour. *Built as a full-screen sheet below 768px; the mobile V02 frames still show the old inline field, so check against design's update.* On mobile the modal becomes a full-screen sheet. The mobile V02 page currently still has the inline search field on Brands and Dine, so design will update it to match. Build desktop first.

## 2. Space around full-image sections

- [x] The full-image Newson's Yard section on Home, and the Newson's Yard banner on About, sit inside a section with top and bottom padding (`section/desktop` / `section/mobile`). That leaves a gap between them and the neighbouring sections instead of butting up against them.
  - Desktop: [Home 286:2924](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-2924) · [About 286:3452](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-3452)
  - Mobile: [Home 286:5573](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-5573) · [About 286:5987](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-5987)
- [x] Build it into the component, *done: `feature_banner` has the section space (60px / 40px) as a top and bottom margin wherever it's used.* so every full-width image section gets the same top and bottom space wherever it's used.

## 3. Gallery controls centred

- [x] The previous/next controls under the mobile Brand detail gallery are horizontally centred, with equal side padding (24px each side). Apply this to any gallery or carousel controls. *Built for the image gallery and card carousels: 145px each side at 390, as Figma.* [Mobile Brand detail 286:5646](https://www.figma.com/design/REw9zZENN4OEozQHrt17pD/Pimlico-Visuals---V01?node-id=286-5646)

## 4. No clipped text

- [x] Headings use cap-height trim (`text-box: trim-both cap alphabetic`), so the tails of letters like j, y and q extend below the text box.
  - Containers holding these headings must not clip: no `overflow: hidden`.
  - Card text areas, section headings and form headings are the usual cases. Examples: brand names on mobile Brands, and "Send us an enquiry" on mobile Contact.
  - If a container has to clip (an image crop, say), add bottom padding at least equal to the descender depth (about 0.25em).
  - Check at 390px, where long names wrap.
  - *Checked 15 pages at 390 and 1440 with a script that looks for trimmed headings inside clipping boxes. The only case was the mobile card carousels (Home, About, Brand and story related cards), which clipped titles by 1px: the track now has 12px of room below. Brands names and "Send us an enquiry" were fine.*

## 5. Podcast page hidden

- [x] Hide the Podcast episode template for now: *already done in round 3 (19 Nov): the content type, its content, links and route were removed, so there's nothing to hide. Bringing it back would be a rebuild from git history (commit b355818).* no route, no nav or footer links, nothing in related content. Keep the code, if it's built, behind a flag so it can come back later.

## 6. Final checks

- [x] No search icon in any header.
- [x] Brands and Dine: the icon opens the modal, keyboard and focus behaviour works, results show in the page and Clear search resets.
- [x] There's a gap above and below the full-image sections on Home and About.
- [x] The gallery controls are centred.
- [x] No descenders are cut off anywhere, at desktop and mobile.
- [x] The podcast page is unreachable.
