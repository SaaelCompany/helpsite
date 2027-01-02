const { ticketTargetFromQr } = require('../js/qr-target.js');

function assertTarget(raw, href) {
    const target = ticketTargetFromQr(raw, 'https://cv746615.tw1.ru/scan.html');
    if (!target || target.href !== href) {
        console.error('unexpected target for', raw, target);
        process.exit(1);
    }
}

assertTarget('https://cv746615.tw1.ru/form.html?project=bzso&key=BZSO-10', 'form.html?key=BZSO-10&project=bzso');
assertTarget('https://cv746615.tw1.ru/index.html?key=bzso-10&project=bzso', 'form.html?key=BZSO-10&project=bzso');
assertTarget('BZSO-10', 'form.html?key=BZSO-10');
if (ticketTargetFromQr('https://example.com/other', 'https://cv746615.tw1.ru/scan.html') !== null) {
    console.error('foreign url should not open a ticket');
    process.exit(1);
}
console.log('ok');
