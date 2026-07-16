import Alpine from 'alpinejs';
import focus from '@alpinejs/focus';
import Chart from 'chart.js/auto';

window.Alpine = Alpine;
window.Chart = Chart;

// Localisation helpers for Bangla: digits (০-৯) and short month names.
const BN_MONTHS = {
    Jan: 'জানু', Feb: 'ফেব', Mar: 'মার্চ', Apr: 'এপ্রিল', May: 'মে', Jun: 'জুন',
    Jul: 'জুলাই', Aug: 'আগস্ট', Sep: 'সেপ্ট', Oct: 'অক্টো', Nov: 'নভে', Dec: 'ডিসে',
};
const isBn = () => document.documentElement.lang === 'bn';

// Digits only (for amounts in tooltips/axes).
window.bnDigits = (s) =>
    isBn() ? String(s).replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[+d]) : String(s);

// Digits + month names (for dates).
window.bnText = (s) =>
    isBn()
        ? String(s)
              .replace(/\b(Jan|Feb|Mar|Apr|May|Jun|Jul|Aug|Sep|Oct|Nov|Dec)\b/g, (m) => BN_MONTHS[m])
              .replace(/[0-9]/g, (d) => '০১২৩৪৫৬৭৮৯'[+d])
        : String(s);

Alpine.plugin(focus);

// Shared Chart.js defaults tuned for the Emerald Apothecary theme.
Chart.defaults.font.family =
    "'Inter', 'Hind Siliguri', ui-sans-serif, system-ui, sans-serif";
Chart.defaults.color = '#64748b';
Chart.defaults.plugins.legend.labels.usePointStyle = true;
Chart.defaults.plugins.legend.labels.boxWidth = 8;

Alpine.start();

// In Bangla, render every numeric UI value (dates, counts, quantities, IDs)
// in Bengali numerals + month names. Runs over `.font-numeric` elements.
function localizeDigitsToBengali(root = document) {
    if (!isBn()) return;
    root.querySelectorAll('.font-numeric').forEach((el) => {
        const tw = document.createTreeWalker(el, NodeFilter.SHOW_TEXT);
        let node;
        while ((node = tw.nextNode())) {
            if (/[0-9A-Z]/.test(node.nodeValue)) {
                node.nodeValue = window.bnText(node.nodeValue);
            }
        }
    });
}
document.addEventListener('DOMContentLoaded', () => localizeDigitsToBengali());
