/* Homepage curation deliberately saves only after the editor submits the form. */
(() => {
  'use strict';
  const form = document.getElementById('by-featured-form');
  const status = document.getElementById('by-featured-status');
  if (!form || !status) return;
  let dirty = false;
  form.addEventListener('input', () => {
    dirty = true;
    status.textContent = '有未保存的更改';
  });
  form.addEventListener('submit', () => {
    dirty = false;
    status.textContent = '正在保存…';
  });
  window.addEventListener('beforeunload', (event) => {
    if (!dirty) return;
    event.preventDefault();
    event.returnValue = '';
  });
})();
