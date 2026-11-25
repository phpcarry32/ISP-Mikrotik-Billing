// Vendor the supplied AdminLTE theme assets (full stylesheet + ES module) into
// resources/ so the app build does not depend on the untracked ADMIN LTD folder.
const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const sourceDir = path.join(root, 'ADMIN LTD', 'dist');

const banner = (title) =>
    `/*! AdminLTE v4.10.2 | Copyright 2014-2026 Colorlib | MIT License\n` +
    ` * ${title} copied from ADMIN LTD/dist. Regenerate with node scripts/build-adminlte-sidebar.cjs. */\n`;

const targets = [
    {
        from: path.join(sourceDir, 'css', 'adminlte.css'),
        to: path.join(root, 'resources', 'sass', 'vendor', 'adminlte', 'adminlte.css'),
        title: 'Full AdminLTE stylesheet (Bootstrap 5.3.8 + AdminLTE components).',
    },
    {
        from: path.join(sourceDir, 'js', 'adminlte.esm.js'),
        to: path.join(root, 'resources', 'js', 'vendor', 'adminlte.js'),
        title: 'Full AdminLTE ES module (sidebar, treeview, overlay, cards, color mode).',
    },
];

for (const { from, to, title } of targets) {
    fs.mkdirSync(path.dirname(to), { recursive: true });
    // Drop @charset: the SCSS build emits its own, and a mid-file one is invalid CSS.
    const body = fs.readFileSync(from, 'utf8').replace(/^@charset[^;]+;\s*/gm, '');
    fs.writeFileSync(to, banner(title) + body);
    console.log(`Vendored ${path.relative(root, to)}`);
}
