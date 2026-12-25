<?php

declare(strict_types=1);

namespace SystemValuation\Render;

use SystemValuation\Warnings;

/** Plain-text report of an output document, in Malay (ms) or English (en). */
final class TextRenderer
{
    private const LABELS = [
        'ms' => [
            'disclaimer' => 'Anggaran berasaskan bukti dalam bentuk julat, bukan fakta atau harga rasmi. Ia bukan penilaian rasmi aset, IP atau syarikat.',
            'title' => 'Anggaran system-valuation',
            'model' => 'Model',
            'provisional' => 'sementara',
            'category' => 'Kategori pembinaan',
            'size' => 'Saiz',
            'effort' => 'Usaha (jam-orang)',
            'cost' => 'Kos (RM)',
            'value' => 'Nilai kepada pelanggan (RM)',
            'cash' => 'daripadanya, tunai',
            'extras' => 'termasuk kos tambahan',
            'maintenance' => 'Penyelenggaraan setahun (asing)',
            'price' => 'Julat harga cadangan (RM)',
            'floor' => 'Lantai (kos + margin)',
            'ceiling' => 'Siling (nilai)',
            'range' => 'julat %d%%',
            'median' => 'median',
            'warnings' => 'Amaran',
            'trace' => 'Jejak kiraan',
            'accuracy' => 'Ketepatan model (LOOCV)',
            'none' => 'tiada',
        ],
        'en' => [
            'disclaimer' => null,
            'title' => 'system-valuation estimate',
            'model' => 'Model',
            'provisional' => 'provisional',
            'category' => 'Build category',
            'size' => 'Size',
            'effort' => 'Effort (person-hours)',
            'cost' => 'Cost (RM)',
            'value' => 'Value to client (RM)',
            'cash' => 'of which cash',
            'extras' => 'including extra costs',
            'maintenance' => 'Yearly maintenance (separate)',
            'price' => 'Suggested price range (RM)',
            'floor' => 'Floor (cost + margin)',
            'ceiling' => 'Ceiling (value)',
            'range' => '%d%% range',
            'median' => 'median',
            'warnings' => 'Warnings',
            'trace' => 'Calculation trace',
            'accuracy' => 'Model accuracy (LOOCV)',
            'none' => 'none',
        ],
    ];

    /** @param array<string, mixed> $out */
    public static function render(array $out, string $lang = 'ms', bool $withTrace = false): string
    {
        $t = self::LABELS[$lang] ?? self::LABELS['ms'];
        $pct = (int) round($out['confidence'] * 100);
        $range = sprintf($t['range'], $pct);
        $m = $out['model'];
        $lines = [];
        $lines[] = $t['title'];
        $lines[] = str_repeat('=', strlen($t['title']));
        $lines[] = sprintf('%s: %s@%s%s', $t['model'], $m['id'], $m['version'], $m['provisional'] ? " ({$t['provisional']})" : '');
        if (is_array($m['accuracy'])) {
            $a = $m['accuracy'];
            $lines[] = sprintf('%s: n=%d, MdMRE=%.2f, Pred(25)=%.2f, SA=%.2f, %s=%.2f', $t['accuracy'], $a['n'], $a['mdmre'], $a['pred25'], $a['sa'], sprintf($t['range'], 80), $a['coverage80']);
        }
        $lines[] = sprintf('%s: %s', $t['category'], $out['build_category']);
        $lines[] = sprintf('%s: %s %s', $t['size'], number_format($out['size']['value'], 1), $out['size']['unit']);
        $lines[] = '';
        $lines[] = self::row($t['effort'], $out['effort_hours'], $range, $t['median']);
        $lines[] = self::row($t['cost'], $out['cost_myr'], $range, $t['median']);
        if ($out['cost_myr']['extras_myr'] > 0) {
            $lines[] = sprintf('  %-28s %s', $t['extras'], self::num($out['cost_myr']['extras_myr']));
        }
        if ($out['value_myr'] !== null) {
            $v = $out['value_myr'];
            $lines[] = sprintf('%-30s %s – %s (%s %s)', $t['value'], self::num($v['low']), self::num($v['high']), $t['median'], self::num($v['mid']));
            if ($v['cash']['mid'] !== $v['mid']) {
                $lines[] = sprintf('  %-28s %s – %s (%s %s)', $t['cash'], self::num($v['cash']['low']), self::num($v['cash']['high']), $t['median'], self::num($v['cash']['mid']));
            }
        }
        $p = $out['price_myr'];
        $lines[] = sprintf('%-30s %s – %s', $t['price'], self::num($p['suggested']['low']), self::num($p['suggested']['high']));
        $lines[] = sprintf('  %-28s %s', $t['floor'], self::num($p['floor']));
        $lines[] = sprintf('  %-28s %s', $t['ceiling'], $p['ceiling'] === null ? $t['none'] : self::num($p['ceiling']));
        if ($p['maintenance_year'] !== null) {
            $lines[] = sprintf('%-30s %s – %s', $t['maintenance'], self::num($p['maintenance_year']['low']), self::num($p['maintenance_year']['high']));
        }
        $lines[] = '';
        $lines[] = $t['warnings'] . ':';
        if ($out['warnings'] === []) {
            $lines[] = '  - ' . $t['none'];
        }
        foreach ($out['warnings'] as $w) {
            $lines[] = '  - ' . Warnings::format($w['code'], $w['params'], $lang);
        }
        if ($withTrace) {
            $lines[] = '';
            $lines[] = $t['trace'] . ':';
            foreach ($out['trace'] as $i => $s) {
                $lines[] = sprintf('  %2d. %s: %s', $i + 1, $s['step'], $s['formula']);
                $lines[] = '      = ' . json_encode($s['result'], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES)
                    . ($s['source'] ? '  [' . $s['source'] . ']' : '');
            }
        }
        $lines[] = '';
        $lines[] = $t['disclaimer'] ?? $out['disclaimer'];
        return implode("\n", $lines) . "\n";
    }

    /** @param array<string, float> $r */
    private static function row(string $label, array $r, string $range, string $median): string
    {
        return sprintf('%-30s %s – %s (%s), %s %s', $label, self::num($r['low']), self::num($r['high']), $range, $median, self::num($r['median']));
    }

    /** Two significant figures for display, so the report does not suggest false precision. */
    private static function num(float $v, int $sig = 2): string
    {
        if ($v == 0.0) {
            return '0';
        }
        $digits = (int) floor(log10(abs($v))) + 1;
        $rounded = round($v, $sig - $digits);
        return number_format($rounded, max(0, $sig - $digits));
    }
}
