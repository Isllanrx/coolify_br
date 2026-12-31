(() => {
    if (window.coolifyPtBr) return;
    const exact = new Map(Object.entries(__EXACT__));
    const inner = new Map(Object.entries(__INNER__));
    const actions = new Map(Object.entries(__ACTIONS__));
    const patterns = __PATTERNS__.map(([source, target, weak, literal]) => [new RegExp(source, 's'), target, weak, literal]);
    const attributes = ['title', 'placeholder', 'aria-label', 'alt', 'data-tooltip'];
    const skipped = 'script,style,code,pre,textarea,svg,.xterm,.monaco-editor,[contenteditable="true"],[data-no-translate]';
    const units = { s: 's', m: ' min', h: ' h', d: ' d', w: ' sem', mo: ' meses', y: ' a' };
    const plurals = new Map(Object.entries({ parado: 'parados', encerrado: 'encerrados', degradado: 'degradados', 'saudável': 'saudáveis', 'não saudável': 'não saudáveis', desconhecido: 'desconhecidos', pausado: 'pausados', cancelado: 'cancelados', 'concluído': 'concluídos', 'crítico': 'críticos', alto: 'altos', baixo: 'baixos', 'médio': 'médios', pendente: 'pendentes' }));
    const months = ['Jan', 'Feb', 'Mar', 'Apr', 'May', 'Jun', 'Jul', 'Aug', 'Sep', 'Oct', 'Nov', 'Dec'];
    const cache = new Map();

    const value = (text, depth) => inner.get(text) ?? exact.get(text) ?? (depth < 3 ? resolve(text, true, depth + 1) : null) ?? text;

    const composed = (key, depth) => {
        for (const separator of [' | ', ' · ', ' — ', ' > ']) {
            if (!key.includes(separator)) continue;
            const parts = key.split(separator);
            const translated = parts.map((part) => value(part, depth));
            if (translated.some((part, index) => part !== parts[index])) return translated.join(separator);
        }
        return null;
    };

    const counted = (key, depth) => {
        const match = /^([+~]?\d[\d.,]*%?) (.+)$/.exec(key);
        if (!match) return null;
        const noun = inner.get(match[2]) ?? (depth < 3 ? resolve(match[2], true, depth + 1) : null);
        if (!noun) return null;
        return `${match[1]} ${match[1] === '1' ? noun : plurals.get(noun) ?? noun}`;
    };

    const timed = (key) => {
        const match = /^(\d+)(s|m|h|d|w|mo|y) ago$/.exec(key);
        return match ? `há ${match[1]}${units[match[2]]}` : null;
    };

    const dated = (key) => {
        const match = /^(?:[A-Z][a-z]{2}, )?([A-Z][a-z]{2}) (\d{1,2}), (\d{4})(?: (\d{1,2}):(\d{2})(?: ([AP])M)?)?$/.exec(key);
        const month = match ? months.indexOf(match[1]) + 1 : 0;
        if (!month) return null;
        const date = `${match[2].padStart(2, '0')}/${String(month).padStart(2, '0')}/${match[3]}`;
        if (!match[4]) return date;
        const hour = match[6] ? (Number(match[4]) % 12) + (match[6] === 'P' ? 12 : 0) : Number(match[4]);
        return `${date} ${String(hour).padStart(2, '0')}:${match[5]}`;
    };

    const state = (key) => {
        const match = /^([A-Z][a-z]+(?: [a-z]+)?) \(([a-z]+)((?:, [a-z]+)*)\)$/.exec(key);
        if (!match || !inner.has(match[1].toLowerCase()) || !inner.has(match[2])) return null;
        const main = inner.get(match[1].toLowerCase());
        const rest = match[3].split(', ').filter(Boolean).map((part) => inner.get(part) ?? part);
        return `${main[0].toUpperCase()}${main.slice(1)} (${[inner.get(match[2]), ...rest].join(', ')})`;
    };

    const audited = (key) => {
        if (actions.has(key)) return actions.get(key)[0].toUpperCase() + actions.get(key).slice(1);
        const words = key.split(' ');
        for (let size = Math.min(5, words.length - 1); size > 0; size--) {
            const action = actions.get(words.slice(-size).join(' '));
            if (action && words.length - size <= 3) return `${value(words.slice(0, -size).join(' '), 2)}: ${action}`;
        }
        return null;
    };

    const sentences = (key, depth) => {
        const parts = key.split(/(?<=[.?!]) (?=[A-Z"'{])/);
        if (parts.length < 2) return null;
        const translated = parts.map((part) => resolve(part, false, depth + 1));
        return translated.some((part) => part !== null) ? translated.map((part, index) => part ?? parts[index]).join(' ') : null;
    };

    const matched = (key, isAttribute, depth) => {
        for (const [source, target, weak, literal] of patterns) {
            if ((weak && !isAttribute) || !key.includes(literal)) continue;
            const match = source.exec(key);
            if (!match) continue;
            let index = 0;
            return target.replace(/\{\}/g, () => value(match[++index] ?? '', depth));
        }
        return null;
    };

    function resolve(key, isAttribute, depth) {
        if (key.startsWith('[Coolify] ')) return `[Coolify] ${value(key.slice(10), depth)}`;
        return exact.get(key) ?? timed(key) ?? dated(key) ?? state(key) ?? counted(key, depth) ?? (isAttribute && key.includes(' — ') ? composed(key, depth) : null) ?? matched(key, isAttribute, depth) ?? composed(key, depth) ?? (depth < 2 ? sentences(key, depth) : null);
    }

    const lookup = (text, isAttribute = false, isAudit = false) => {
        const key = text.replace(/\s+/g, ' ').trim();
        if (key.length < 2 || key.length > 2000 || !/[A-Za-z]{2}/.test(key)) return null;
        const id = `${isAttribute ? 1 : 0}${isAudit ? 1 : 0}${key}`;
        if (cache.has(id)) return cache.get(id);
        let translated = (isAudit ? audited(key) : null) ?? resolve(key, isAttribute, 0);
        if (translated === key) translated = null;
        if (cache.size > 30000) cache.clear();
        cache.set(id, translated);
        return translated;
    };

    const brand = (text) => text.replace(/\bCoolify\b(?! Cloud)/g, 'Atlas');

    const isAudit = () => location.pathname.endsWith('/audit-log');
    const done = new WeakMap();

    const translateLines = (node) => {
        const next = node.data.split('\n').map((line) => (line.length < 300 ? lookup(line) ?? line : line)).join('\n');
        done.set(node, next);
        if (next !== node.data) node.data = next;
    };

    const translateText = (node) => {
        const parent = node.parentElement;
        if (!parent || done.get(node) === node.data) return;
        if (parent.matches('.activity-monitor-log pre')) return translateLines(node);
        if (parent.closest(skipped)) return;
        if (parent.tagName === 'OPTION' && !parent.hasAttribute('value')) return;
        const translated = lookup(node.data, false, isAudit());
        if (translated === null && !node.data.includes('Coolify')) return;
        const next = brand(translated === null ? node.data : node.data.match(/^\s*/)[0] + translated + node.data.match(/\s*$/)[0]);
        done.set(node, next);
        if (next !== node.data) node.data = next;
    };

    const translateAttributes = (element) => {
        for (const name of attributes) {
            const current = element.getAttribute(name);
            if (!current || done.get(element)?.[name] === current) continue;
            const found = lookup(current, true, isAudit());
            if (found === null && !current.includes('Coolify')) continue;
            const translated = brand(found ?? current);
            done.set(element, { ...done.get(element), [name]: translated });
            element.setAttribute(name, translated);
        }
    };

    const translateTree = (root) => {
        if (root.nodeType === Node.TEXT_NODE) return translateText(root);
        if (root.nodeType !== Node.ELEMENT_NODE) return;
        if (root.matches('.xterm,script,style')) return;
        translateAttributes(root);
        const walker = document.createTreeWalker(root, NodeFilter.SHOW_TEXT | NodeFilter.SHOW_ELEMENT);
        while (walker.nextNode()) {
            if (walker.currentNode.nodeType === Node.TEXT_NODE) translateText(walker.currentNode);
            else translateAttributes(walker.currentNode);
        }
    };

    new MutationObserver((records) => {
        for (const record of records) {
            if (record.type === 'characterData') translateText(record.target);
            else if (record.type === 'attributes') translateAttributes(record.target);
            else record.addedNodes.forEach(translateTree);
        }
    }).observe(document.documentElement, { childList: true, subtree: true, characterData: true, attributes: true, attributeFilter: attributes });

    const shortMonths = ['jan', 'fev', 'mar', 'abr', 'mai', 'jun', 'jul', 'ago', 'set', 'out', 'nov', 'dez'];
    window.Apex = window.Apex ?? {};
    window.Apex.chart = {
        ...window.Apex.chart,
        defaultLocale: 'pt-br',
        locales: [{
            name: 'pt-br',
            options: {
                months: ['janeiro', 'fevereiro', 'março', 'abril', 'maio', 'junho', 'julho', 'agosto', 'setembro', 'outubro', 'novembro', 'dezembro'],
                shortMonths,
                days: ['domingo', 'segunda-feira', 'terça-feira', 'quarta-feira', 'quinta-feira', 'sexta-feira', 'sábado'],
                shortDays: ['dom', 'seg', 'ter', 'qua', 'qui', 'sex', 'sáb'],
                toolbar: { exportToSVG: 'Baixar SVG', exportToPNG: 'Baixar PNG', exportToCSV: 'Baixar CSV', menu: 'Menu', selection: 'Seleção', selectionZoom: 'Zoom da seleção', zoomIn: 'Aumentar zoom', zoomOut: 'Diminuir zoom', pan: 'Mover', reset: 'Redefinir zoom' },
            },
        }],
    };

    window.coolifyPtBr = { lookup };
    translateTree(document.documentElement);
})();
