// KhoonKiAwaz front-end behaviour. Every feature also works without JavaScript;
// this file only adds the mobile menu, dialogs, toasts and the step-by-step request form.
document.documentElement.classList.add('js');

document.addEventListener('DOMContentLoaded', () => {
  // Mobile menu (hamburger)
  const burger = document.getElementById('burger');
  const nav = document.getElementById('nav');
  if (burger && nav) {
    burger.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      burger.setAttribute('aria-expanded', String(open));
    });
  }

  // Toast messages fade away after a few seconds
  document.querySelectorAll('.toast').forEach((t) => setTimeout(() => t.remove(), 4500));

  // Buttons with data-dialog="id" open a <dialog>; [data-close] buttons close it
  document.querySelectorAll('[data-dialog]').forEach((btn) => {
    btn.addEventListener('click', (e) => {
      const dlg = document.getElementById(btn.dataset.dialog);
      if (dlg && dlg.showModal) {
        e.preventDefault();
        if (btn.dataset.request) {
          const field = dlg.querySelector('[name="request_id"]');
          if (field) field.value = btn.dataset.request;
        }
        dlg.showModal();
      }
    });
  });
  document.querySelectorAll('dialog [data-close]').forEach((btn) => {
    btn.addEventListener('click', () => btn.closest('dialog').close());
  });

  initWizard();
});

// Three-step "Post a request" form (NFR-5). The server validates everything again on submit.
function initWizard() {
  const form = document.getElementById('wizard');
  if (!form) return;
  const steps = [...form.querySelectorAll('.wiz-step')];
  const marks = [...document.querySelectorAll('.wiz span')];
  let current = Math.min(Math.max(parseInt(form.dataset.start || '1', 10), 1), steps.length);

  const checks = {
    units: (v) => (Number(v) >= 1 && Number(v) <= 10 ? '' : 'Enter between 1 and 10 units'),
    hospital: (v) => (v.trim().length >= 3 ? '' : 'Enter the hospital name'),
    deadline: (v) => {
      if (!v) return 'Choose a deadline';
      return new Date(v) > new Date() ? '' : 'The deadline must be in the future';
    },
    contact_phone: (v) => (/^03\d{2}[ -]?\d{7}$/.test(v.trim()) ? '' : 'Enter a valid number like 0300 1234567'),
  };

  function show(n) {
    current = n;
    steps.forEach((s, i) => s.classList.toggle('on', i === n - 1));
    marks.forEach((m, i) => {
      m.classList.toggle('on', i === n - 1);
      m.classList.toggle('done', i < n - 1);
    });
    form.querySelector('[data-back]').hidden = n === 1;
    form.querySelector('[data-next]').hidden = n === steps.length;
    form.querySelector('[type="submit"]').hidden = n !== steps.length;
    if (n === steps.length) fillReview();
  }

  function validStep(n) {
    let ok = true;
    steps[n - 1].querySelectorAll('input, select').forEach((el) => {
      const check = checks[el.name];
      if (!check) return;
      const msg = check(el.value);
      const err = document.getElementById('e-' + el.name);
      if (err) err.textContent = msg;
      el.classList.toggle('bad', !!msg);
      el.setAttribute('aria-invalid', msg ? 'true' : 'false');
      if (msg && ok) { el.focus(); ok = false; }
    });
    return ok;
  }

  function fillReview() {
    const review = document.getElementById('review');
    if (!review) return;
    const f = new FormData(form);
    const area = f.get('area') || 'all areas';
    review.textContent = `${f.get('blood_group')} blood, ${f.get('units')} unit(s), ${f.get('hospital')} (${area}). ` +
      'Your request is shown publicly only after admin approval.';
  }

  form.querySelector('[data-next]').addEventListener('click', () => { if (validStep(current)) show(current + 1); });
  form.querySelector('[data-back]').addEventListener('click', () => show(current - 1));
  form.addEventListener('submit', (e) => {
    for (let i = 1; i <= steps.length; i++) {
      if (!validStep(i)) { e.preventDefault(); show(i); validStep(i); return; }
    }
  });
  show(current);
}
