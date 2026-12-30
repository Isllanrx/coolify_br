<?php
[$_, $root] = $argv;
$out = [];
$skipCalls = ['__', 'trans', 'trans_choice', 'route', 'config', 'env', 'view', 'ray', 'startComponent', 'extends', 'where', 'whereIn', 'orWhere', 'select', 'orderBy', 'pluck', 'getSetting', 'hasMany', 'belongsTo', 'preg_match', 'preg_replace', 'str_starts_with', 'yieldPushContent', 'startSection', 'startPush', 'can', 'authorize', 'property_exists', 'method_exists'];
$scan = function (string $path, bool $blade) use (&$out, $root, $skipCalls) {
    $t = token_get_all(file_get_contents($path));
    $name = str_replace([str_replace('\\', '/', $root).'/', 'storage/framework/views/'], '', str_replace('\\', '/', $path));
    if ($blade && preg_match('~PATH (.+?) ENDPATH~', file_get_contents($path), $m)) {
        $name = preg_replace('~^.*resources/views/~', '', str_replace('\\', '/', $m[1]));
    }
    $attr = 0; $call = []; $last = '';
    for ($i = 0, $n = count($t); $i < $n; $i++) {
        $x = $t[$i]; $id = is_array($x) ? $x[0] : null; $c = is_array($x) ? $x[1] : $x;
        if ($id === T_ATTRIBUTE) { $attr = 1; continue; }
        if ($attr) { if ($c === '[') $attr++; if ($c === ']') $attr--; continue; }
        if ($c === '(') { $call[] = $last; continue; }
        if ($c === ')') { array_pop($call); $last = ''; continue; }
        if (in_array($id, [T_STRING, T_CLASS, T_NAME_FULLY_QUALIFIED])) { $last = $c; continue; }
        if (in_array($id, [T_WHITESPACE, T_COMMENT, T_DOC_COMMENT])) continue;
        $line = is_array($x) ? $x[2] : 0;
        if ($id === T_INLINE_HTML) { $out[] = ['h', $c, $name, $line]; $last = ''; continue; }
        if ($id === T_CONSTANT_ENCAPSED_STRING) {
            if (! in_array(end($call), $skipCalls, true)) $out[] = ['s', stripslashes(substr($c, 1, -1)), $name, $line, end($call) ?: ''];
            $last = ''; continue;
        }
        if ($c === '"' || $id === T_START_HEREDOC) {
            $s = ''; $depth = 0;
            for ($i++; $i < $n; $i++) {
                $y = $t[$i]; $yid = is_array($y) ? $y[0] : null; $yc = is_array($y) ? $y[1] : $y;
                if ($yc === '"' && ! $depth || $yid === T_END_HEREDOC) break;
                if ($yid === T_ENCAPSED_AND_WHITESPACE && ! $depth) $s .= stripcslashes($yc);
                elseif (in_array($yid, [T_CURLY_OPEN, T_DOLLAR_OPEN_CURLY_BRACES])) { $depth++; $s .= '{}'; }
                elseif ($yc === '}' && $depth) $depth--;
                elseif ($yid === T_VARIABLE && ! $depth) $s .= '{}';
            }
            $out[] = ['s', $s, $name, $line, end($call) ?: ''];
        }
        $last = '';
    }
};
foreach (new RecursiveIteratorIterator(new RecursiveDirectoryIterator("$root/app", FilesystemIterator::SKIP_DOTS)) as $f) {
    $p = str_replace('\\', '/', $f->getPathname());
    if (str_ends_with($p, '.php') && ! preg_match('~app/(Console|Mcp|Http/Controllers/Api|Notifications|OpenApi|Providers|Policies)~', $p)) $scan($p, false);
}
foreach (glob("$root/bootstrap/helpers/*.php") as $p) $scan($p, false);
foreach (glob("$root/storage/framework/views/*.php") as $p) $scan($p, true);
file_put_contents('php://stdout', json_encode($out, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE));
