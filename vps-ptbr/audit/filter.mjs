import { readFileSync, writeFileSync, readdirSync } from 'node:fs';
import { execFileSync } from 'node:child_process';
const [input, output] = process.argv.slice(2);
const R = new URL('../../', import.meta.url).pathname.replace(/^\/([A-Za-z]:)/, '$1');
globalThis.window = {}; globalThis.Node = { TEXT_NODE: 3, ELEMENT_NODE: 1 }; globalThis.NodeFilter = { SHOW_TEXT: 4, SHOW_ELEMENT: 1 };
globalThis.MutationObserver = class { observe() {} }; globalThis.document = { documentElement: { nodeType: 0 } }; globalThis.location = { pathname: '/' };
const js = readFileSync(R + 'public/ptbr/ptbr.js', 'utf8'); (0, eval)(js);
const lookup = window.coolifyPtBr.lookup;
const pt = JSON.parse(execFileSync(process.env.PHP ?? 'php', ['-r', '$o=[];foreach(glob("lang/pt-br/*.php") as $f)foreach(include $f as $v)$o[]=$v;$e=[];foreach(glob("lang/en/*.php") as $f)foreach(include $f as $v)$e[]=$v;echo json_encode([$o,$e]);'], { cwd: R, maxBuffer: 1e8 }));
const words = (s) => s.toLowerCase().match(/[a-zà-ú]{2,}/g) ?? [];
const W = (list) => new Set(list.flatMap((v) => typeof v === 'string' ? words(v) : []));
const ptW = W(pt[0]), enW = W(pt[1]);
const only = new Set([...enW].filter((w) => !ptW.has(w)));
const items = JSON.parse(readFileSync(input, 'utf8'));
const out = new Map();
const css = (s) => { const t = s.split(/\s+/); return t.filter((x) => /^-?[a-z0-9!\[\]*&>.]+([-:\/][^\s]+)+$/.test(x) || /^(flex|grid|hidden|block|relative|absolute|w-full|truncate|fixed|inline|underline|rounded|border|group|font|shadow|table|icon|button|input|box|menu)$/.test(x)).length / t.length > 0.35; };
const add = (raw, file, kind, line) => {
  const s = raw.replace(/&amp;/g, '&').replace(/&#0?39;|&#x27;/g, "'").replace(/&quot;/g, '"').replace(/&nbsp;/g, ' ').replace(/\s+/g, ' ').trim();
  if (s.length < 2 || s.length > 900 || !/[A-Za-z]{2}/.test(s)) return;
  if (kind === 's' && !/^[^a-z]*[A-Z{]/.test(s) && !/ /.test(s)) return;
  if (kind === 's' && /::|->|=>|\\|^select |^SELECT |https?:\/\/\S+$|^docker |^\/|\.(php|js|svg|png|sh|yml|yaml|json)$|^[A-Z0-9_]+$|^[A-Za-z]+[a-z][A-Z]\w*$|&&|\|\||2>|^[a-z_]+\.[a-z_.]+$|===|function|=\s*\$|^\w+=/.test(s)) return;
  if (css(s)) return;
  const ws = words(s.replace(/\{[^}]*\}|https?:\S+/g, ' '));
  if (!ws.some((w) => only.has(w))) return;
  const probe = s.replace(/\{\}/g, 'abc12');
  for (const a of [false, true]) if (lookup(probe, a) !== null) return;
  if (!out.has(s)) out.set(s, `${kind}|${file}:${line}`);
};
const quoted = /'((?:[^'\\\n]|\\.)*)'|"((?:[^"\\\n]|\\.)*)"|`([^`]*)`/g;
const jsStrings = (code, file, line) => { for (const m of code.matchAll(quoted)) add((m[1] ?? m[2] ?? m[3]).replace(/\\'/g, "'").replace(/\$\{[^}]*\}/g, '{}'), file, 'j', line); };
for (const [k, s, file, line, call] of items) {
  if (k === 's') { if (s.includes('<') && / /.test(s)) s.split(/<[^>]*>/).forEach((x) => add(x, file, 's', line)); else add(s, file, 's:' + call, line); 
    if (/^[\w$!(].*['"`]/.test(s)) jsStrings(s, file, line); continue; }
  let h = s;
  for (const m of h.matchAll(/<script[^>]*>([\s\S]*?)<\/script>/g)) jsStrings(m[1].replace(/^\s*\/\/.*$/gm, ''), file, line);
  h = h.replace(/<(script|style|svg)\b[\s\S]*?(<\/\1>|$)/g, ' ').replace(/<!--[\s\S]*?-->/g, '');
  for (const m of h.matchAll(/([\w:@.-]+)="([^"]*)"/g)) {
    if (/^(title|placeholder|aria-label|alt|data-tooltip|label|content|value|aria-description|data-[\w-]+)$/.test(m[1])) add(m[2], file, '@' + m[1], line);
    else if (/^(x-|:|@)/.test(m[1])) jsStrings(m[2].replace(/&#0?39;/g, "'"), file, line);
  }
  h.replace(/<[a-zA-Z\/!](?:"[^"]*"|'[^']*'|[^>"'])*>?/g, '\0').replace(/^[^<>]*?"[^>]*>/, '\0').split('\0').forEach((x) => { if (!/[<>=]/.test(x)) add(x, file, 'h', line); });
}
const walk = (d) => readdirSync(d, { withFileTypes: true }).flatMap((e) => e.isDirectory() ? walk(d + '/' + e.name) : [d + '/' + e.name]);
for (const p of walk(R + 'resources/js')) if (/\.(js|svelte|ts)$/.test(p) && !/test\./.test(p)) { const c = readFileSync(p, 'utf8').replace(/^\s*(\/\/|\*|\/\*).*$/gm, ''); jsStrings(c, p.slice(R.length), 0); if (p.endsWith('.svelte')) c.replace(/<script[\s\S]*?<\/script>|<style[\s\S]*?<\/style>/g, '').replace(/<[^>]*>/g, '\0').split('\0').forEach((x) => add(x, p.slice(R.length), 'h', 0)); }
const rows = [...out].sort((a, b) => a[1].split('|')[1].localeCompare(b[1].split('|')[1]));
writeFileSync(output, rows.map(([s, w]) => `${w}\t${s}`).join('\n'));
const by = {}; for (const [, w] of rows) { const f = w.split('|')[1].split(':')[0].split('/').slice(0, 2).join('/'); by[f] = (by[f] ?? 0) + 1; }
console.log(rows.length, by);
