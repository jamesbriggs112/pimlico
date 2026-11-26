# Filter bar

Figma "Filter link" in the Brands, Dine and News filter bars: category links in Label/Nav. The active filter is underlined (3px offset, `aria-current`); hover moves the underline to 6px. Centred (Brands, News) or left-aligned (Dine). Scrolls sideways on mobile.

`includes/views.inc` builds the items for Brands, Dine and News.

With a `search` prop (Brands and Dine, V02 Figma 286:2985) the filters align left from the page margin and the search icon sits on the right, outside the `<nav>`: see `search_modal`.
