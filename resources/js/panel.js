import * as bootstrap from 'bootstrap';
import Chart from 'chart.js/auto';

window.bootstrap = bootstrap;
window.Chart = Chart;

document.addEventListener('DOMContentLoaded', () => {
  document.querySelectorAll('#dcteToastContainer .toast').forEach((el) => {
    bootstrap.Toast.getOrCreateInstance(el).show();
  });
});
