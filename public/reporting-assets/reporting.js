(() => {
  'use strict';

  // 1. Delete confirmation modal via native <dialog> (modern-web-guidance: dialog)
  const deleteDialog = document.getElementById('delete-confirm-dialog');
  const deleteTitleEl = document.getElementById('delete-confirm-item');
  const deleteForm = document.getElementById('delete-confirm-form');

  if (deleteDialog && deleteForm) {
    document.querySelectorAll('[data-delete-action]').forEach((trigger) => {
      trigger.addEventListener('click', () => {
        const action = trigger.getAttribute('data-delete-action');
        const label = trigger.getAttribute('data-delete-label') || 'this report';
        if (!action) return;

        deleteForm.setAttribute('action', action);
        if (deleteTitleEl) {
          deleteTitleEl.textContent = label;
        }
        deleteDialog.showModal();
      });
    });

    deleteDialog.addEventListener('close', () => {
      deleteDialog.returnValue = '';
    });

    // Progressive enhancement fallback for closedby="any" where unsupported (e.g. Safari)
    if (!('closedBy' in HTMLDialogElement.prototype)) {
      const outside = (e, dialog) => {
        const r = dialog.getBoundingClientRect();
        return e.clientX < r.left || e.clientX > r.right || e.clientY < r.top || e.clientY > r.bottom;
      };
      for (const dialog of document.querySelectorAll('dialog[closedby="any"]')) {
        let pressedOutside = false;
        dialog.addEventListener('pointerdown', (e) => {
          pressedOutside = outside(e, dialog);
        });
        dialog.addEventListener('pointerup', (e) => {
          if (pressedOutside && outside(e, dialog)) {
            dialog.close();
          }
        });
      }
    }
  }

  // 2. Print button (avoids inline onclick per CSP best practice)
  document.querySelectorAll('[data-print-report]').forEach((btn) => {
    btn.addEventListener('click', () => window.print());
  });

  // 3. Live selection counter in the Report Builder form
  const builderForm = document.getElementById('report-builder-form');
  const counterEl = document.getElementById('selection-live-count');
  if (builderForm && counterEl) {
    const updateCounts = () => {
      const screenings = builderForm.querySelectorAll('input[name="selected_screening_ids[]"]:checked').length;
      const routines = builderForm.querySelectorAll('input[name="selected_routine_ids[]"]:checked').length;
      counterEl.textContent = `${screenings} screening(s) & ${routines} routine log(s) selected`;
    };
    builderForm.addEventListener('change', updateCounts);
    updateCounts();
  }
})();
