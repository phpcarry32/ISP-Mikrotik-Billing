const fs = require('node:fs');
const path = require('node:path');
const root = path.resolve(__dirname, '..');
const packageRoot = path.join(root, 'node_modules/bootstrap-icons');
const icons = Object.keys(JSON.parse(fs.readFileSync(path.join(packageRoot, 'font/bootstrap-icons.json'), 'utf8'))).sort();
fs.mkdirSync(path.join(root, 'resources/data'), { recursive: true });
fs.writeFileSync(path.join(root, 'resources/data/bootstrap-icons.json'), JSON.stringify(icons, null, 2) + '\n');
// Reuse the installed Bootstrap router glyph, retaining its MIT license.
const glyph = fs.readFileSync(path.join(packageRoot, 'icons/router-fill.svg'), 'utf8').match(/<path[\s\S]*?(?=<\/svg>)/)[0];
const svg = `<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 64 64"><rect width="64" height="64" rx="12" fill="#0d6efd"/><g transform="translate(12 12) scale(2.5)" fill="white">${glyph}</g></svg>\n`;
fs.writeFileSync(path.join(root, 'public/images/site-icon.svg'), svg);
fs.copyFileSync(path.join(packageRoot, 'LICENSE'), path.join(root, 'public/images/site-icon-LICENSE.txt'));
console.log(`Generated ${icons.length} icon names and the fallback site icon.`);
