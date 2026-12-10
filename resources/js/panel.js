import * as bootstrap from 'bootstrap';

window.bootstrap = bootstrap;

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('#dcteToastContainer .toast').forEach((el) => {
    bootstrap.Toast.getOrCreateInstance(el).show();
  });
});
