# Search modal

Figma "Modal · Search brands" (292:2495, V02): the search icon button in the Brands and Dine filter bars, and the modal search form it opens. Used through `filter_bar`'s `search` prop; `includes/views.inc` passes the props.

- **Trigger:** 44 × 44 button with a 24px search icon in `text/primary`, named by `trigger_label` ("Search brands", "Search places to eat and drink").
- **Modal:** a native `<dialog>` opened with `showModal()`, so the page behind is inert and Esc closes it. The `::backdrop` is `surface/inverse` at 72%. The panel is 720px wide, centred, 80px below the header, `tint/linen-30`, 48px padding and 24px gaps; on mobile it is a full-screen sheet.
- **Content:** title (Heading/S, also the dialog's name), close button, the search field (label visually hidden) with a yellow Search button, and the Body/S helper line.
- **Behaviour (`search_modal.js`):** focus moves to the field, Tab wraps inside the panel, a click on the scrim or the close button closes it, and focus returns to the icon. A search under two characters keeps the modal open.
- **Submit:** GET to `action` (the listing) with `?q=`. The listing shows the results; see the TAD's Search section.
