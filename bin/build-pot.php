#!/usr/bin/env php
<?php
/**
 * Extract translatable strings from the plugin sources into a .pot file.
 *
 * Scans `src/` and `emag-woocommerce.php` for calls to __, _e, _n, _x,
 * _nx, _ex, _n_noop, _nx_noop, esc_html__, esc_html_e, esc_html_x,
 * esc_attr__, esc_attr_e, esc_attr_x — when the text-domain argument
 * is `emag-marketplace-woocommerce`. Every occurrence produces a `#: file:line`
 * reference. Plural forms emit a single `msgid_plural` entry.
 *
 * Usage:
 *   php bin/build-pot.php > languages/emag-marketplace-woocommerce.pot
 *
 * This is a deliberately small reimplementation of `wp i18n make-pot`
 * — it doesn't need wp-cli, runs in CI, and stays portable across
 * macOS + Linux without a PECL dependency. Output format is a subset
 * of the GNU gettext .pot shape understood by poedit and msgfmt.
 */

declare(strict_types=1);

$root = dirname(__DIR__);
$targets = [
    $root . '/emag-woocommerce.php',
];
$dirIterator = new RecursiveIteratorIterator(
    new RecursiveDirectoryIterator($root . '/src', RecursiveDirectoryIterator::SKIP_DOTS)
);
foreach ($dirIterator as $file) {
    if ($file->isFile() && $file->getExtension() === 'php') {
        $targets[] = $file->getPathname();
    }
}

// Each entry: [kind, domainIndex, msgidIndex, (contextIndex | pluralIndex, ctxIndex)].
// __( msg, domain )
// _x( msg, ctx, domain )
// _n( single, plural, number, domain )
// _nx( single, plural, number, ctx, domain )
// _n_noop( single, plural, domain )
// _nx_noop( single, plural, ctx, domain )
$translationFunctions = [
    '__'            => ['single', 1, 0],
    '_e'            => ['single', 1, 0],
    'esc_html__'    => ['single', 1, 0],
    'esc_html_e'    => ['single', 1, 0],
    'esc_attr__'    => ['single', 1, 0],
    'esc_attr_e'    => ['single', 1, 0],
    '_x'            => ['context', 2, 0, 1],
    '_ex'           => ['context', 2, 0, 1],
    'esc_html_x'    => ['context', 2, 0, 1],
    'esc_attr_x'    => ['context', 2, 0, 1],
    '_n'            => ['plural', 3, 0, 1],
    '_nx'           => ['plural_context', 4, 0, 1, 3],
    '_n_noop'       => ['plural', 2, 0, 1],
    '_nx_noop'      => ['plural_context', 3, 0, 1, 2],
];

/** @var array<string, array{ctx: ?string, msgid: string, msgid_plural: ?string, refs: array<int, string>}> $entries */
$entries = [];

$textDomain = 'emag-marketplace-woocommerce';

foreach ($targets as $path) {
    $code = file_get_contents($path);
    if ($code === false) {
        continue;
    }
    $tokens = token_get_all($code);
    $tokenCount = count($tokens);

    for ($i = 0; $i < $tokenCount; $i++) {
        $token = $tokens[$i];
        if (!is_array($token)) {
            continue;
        }
        if ($token[0] !== T_STRING) {
            continue;
        }
        $name = $token[1];
        if (!isset($translationFunctions[$name])) {
            continue;
        }
        // Skip method calls and name-resolved ::names.
        $prev = $i > 0 ? $tokens[$i - 1] : null;
        if (is_array($prev) && ($prev[0] === T_OBJECT_OPERATOR || $prev[0] === T_DOUBLE_COLON || $prev[0] === T_NULLSAFE_OBJECT_OPERATOR)) {
            continue;
        }
        // Next meaningful token must be "(".
        $j = $i + 1;
        while ($j < $tokenCount && is_array($tokens[$j]) && $tokens[$j][0] === T_WHITESPACE) {
            $j++;
        }
        if ($j >= $tokenCount || $tokens[$j] !== '(') {
            continue;
        }

        // Collect argument tokens until matching ")".
        $depth = 1;
        $args = [[]];
        $k = $j + 1;
        while ($k < $tokenCount && $depth > 0) {
            $t = $tokens[$k];
            if ($t === '(') {
                $depth++;
                $args[count($args) - 1][] = $t;
            } elseif ($t === ')') {
                $depth--;
                if ($depth > 0) {
                    $args[count($args) - 1][] = $t;
                }
            } elseif ($depth === 1 && $t === ',') {
                $args[] = [];
            } else {
                $args[count($args) - 1][] = $t;
            }
            $k++;
        }

        $shape = $translationFunctions[$name];
        $kind = $shape[0];
        $domainIndex = $shape[1];
        $msgidIndex = $shape[2];

        $domainValue = extract_string_literal($args[$domainIndex] ?? []);
        if ($domainValue !== $textDomain) {
            continue;
        }
        $msgid = extract_string_literal($args[$msgidIndex] ?? []);
        if ($msgid === null) {
            continue;
        }

        $ctx = null;
        $plural = null;
        if ($kind === 'context') {
            $ctxIndex = $shape[3];
            $ctx = extract_string_literal($args[$ctxIndex] ?? []);
        } elseif ($kind === 'plural') {
            $pluralIndex = $shape[3];
            $plural = extract_string_literal($args[$pluralIndex] ?? []);
        } elseif ($kind === 'plural_context') {
            $pluralIndex = $shape[3];
            $ctxIndex = $shape[4];
            $plural = extract_string_literal($args[$pluralIndex] ?? []);
            $ctx = extract_string_literal($args[$ctxIndex] ?? []);
        }

        $line = is_array($token) ? $token[2] : 0;
        $relPath = ltrim(str_replace($root, '', $path), '/');
        $ref = $relPath . ':' . $line;

        $key = ($ctx ?? '') . "\x04" . $msgid . "\x04" . ($plural ?? '');
        if (!isset($entries[$key])) {
            $entries[$key] = [
                'ctx' => $ctx,
                'msgid' => $msgid,
                'msgid_plural' => $plural,
                'refs' => [],
            ];
        }
        if (!in_array($ref, $entries[$key]['refs'], true)) {
            $entries[$key]['refs'][] = $ref;
        }
    }
}

/**
 * Extract a single PHP string literal from an argument token stream.
 * Returns null when the argument is not a static string (e.g. a variable).
 *
 * @param list<mixed> $tokens
 */
function extract_string_literal(array $tokens): ?string
{
    $collected = '';
    $hasString = false;
    foreach ($tokens as $t) {
        if (is_array($t)) {
            if ($t[0] === T_WHITESPACE) {
                continue;
            }
            if ($t[0] === T_CONSTANT_ENCAPSED_STRING) {
                $hasString = true;
                $literal = $t[1];
                $quote = $literal[0];
                $inner = substr($literal, 1, -1);
                if ($quote === "'") {
                    $collected .= str_replace(["\\'", '\\\\'], ["'", '\\'], $inner);
                } else {
                    $collected .= stripcslashes($inner);
                }
                continue;
            }
            return null;
        }
        if ($t === '.') {
            continue;
        }
        return null;
    }
    return $hasString ? $collected : null;
}

/**
 * Escape a string for emission inside a .po msgid / msgstr.
 */
function po_escape(string $s): string
{
    return str_replace(
        ["\\", "\"", "\n", "\r", "\t"],
        ["\\\\", "\\\"", "\\n", "\\r", "\\t"],
        $s,
    );
}

// Sort by first reference for deterministic output.
uasort($entries, static function (array $a, array $b): int {
    $aRef = $a['refs'][0] ?? '';
    $bRef = $b['refs'][0] ?? '';
    return strcmp($aRef, $bRef);
});

$header = <<<'HEADER'
# Copyright (C) 2026 AppForge Solution Kft.
# This file is distributed under the GPL-2.0-or-later license.
msgid ""
msgstr ""
"Project-Id-Version: eMAG Marketplace Integration for WooCommerce 0.9.0\n"
"Report-Msgid-Bugs-To: https://github.com/Appforge-Solution/emag-marketplace-woocommerce/issues\n"
"Last-Translator: AppForge Solution Kft.\n"
"Language-Team: AppForge Solution Kft.\n"
"MIME-Version: 1.0\n"
"Content-Type: text/plain; charset=UTF-8\n"
"Content-Transfer-Encoding: 8bit\n"
"POT-Creation-Date: 2026-04-23T00:00:00+00:00\n"
"PO-Revision-Date: YEAR-MO-DA HO:MI+ZONE\n"
"X-Generator: bin/build-pot.php\n"
"X-Domain: emag-marketplace-woocommerce\n"

HEADER;

$out = $header;
foreach ($entries as $entry) {
    $out .= "\n";
    foreach ($entry['refs'] as $ref) {
        $out .= "#: {$ref}\n";
    }
    if ($entry['ctx'] !== null && $entry['ctx'] !== '') {
        $out .= 'msgctxt "' . po_escape($entry['ctx']) . "\"\n";
    }
    $out .= 'msgid "' . po_escape($entry['msgid']) . "\"\n";
    if ($entry['msgid_plural'] !== null) {
        $out .= 'msgid_plural "' . po_escape($entry['msgid_plural']) . "\"\n";
        $out .= "msgstr[0] \"\"\n";
        $out .= "msgstr[1] \"\"\n";
    } else {
        $out .= "msgstr \"\"\n";
    }
}

echo $out;
