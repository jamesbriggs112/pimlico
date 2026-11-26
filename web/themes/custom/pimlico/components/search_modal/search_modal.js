/**
 * @file
 * Search modal: opens the native <dialog> from the search icon button.
 *
 * showModal() makes the rest of the page inert and closes on Esc. On top of
 * that: focus goes to the field, Tab and Shift+Tab wrap inside the panel, a
 * click on the scrim (the dialog's own box, outside the panel) or the close
 * button closes it, and focus returns to the icon button afterwards.
 */
((Drupal, once) => {
  const FOCUSABLE =
    'a[href], button:not([disabled]), input:not([disabled]), select, textarea, [tabindex]:not([tabindex="-1"])';

  Drupal.behaviors.pimlicoSearchModal = {
    attach(context) {
      once('search-modal', '[data-search-modal]', context).forEach((root) => {
        const trigger = root.querySelector('.search-modal__trigger');
        const dialog = root.querySelector('.search-modal__dialog');
        const panel = root.querySelector('.search-modal__panel');
        const input = root.querySelector('input[type="search"]');
        if (!trigger || !dialog || typeof dialog.showModal !== 'function') {
          return;
        }

        const open = () => {
          dialog.showModal();
          trigger.setAttribute('aria-expanded', 'true');
          input.focus();
          input.select();
        };

        dialog.addEventListener('close', () => {
          trigger.setAttribute('aria-expanded', 'false');
          trigger.focus();
        });

        trigger.setAttribute('aria-expanded', 'false');
        trigger.addEventListener('click', open);

        root
          .querySelector('[data-search-modal-close]')
          ?.addEventListener('click', () => dialog.close());

        // The dialog box fills the viewport behind the panel, so a click on
        // it, not on the panel, is a click on the scrim.
        dialog.addEventListener('click', (event) => {
          if (event.target === dialog) {
            dialog.close();
          }
        });

        dialog.addEventListener('keydown', (event) => {
          if (event.key !== 'Tab') {
            return;
          }
          const items = [...panel.querySelectorAll(FOCUSABLE)].filter(
            (el) => el.offsetParent !== null,
          );
          const first = items[0];
          const last = items[items.length - 1];
          if (event.shiftKey && document.activeElement === first) {
            event.preventDefault();
            last.focus();
          } else if (!event.shiftKey && document.activeElement === last) {
            event.preventDefault();
            first.focus();
          }
        });

        // A blank search would just reload the page: keep the modal open.
        root.querySelector('form').addEventListener('submit', (event) => {
          input.value = input.value.trim();
          if (input.value.length < 2) {
            event.preventDefault();
            input.focus();
          }
        });
      });
    },
  };
})(Drupal, once);
