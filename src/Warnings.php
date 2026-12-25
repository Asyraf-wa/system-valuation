<?php

declare(strict_types=1);

namespace SystemValuation;

/**
 * Warning messages. The engine emits a code and parameters; renderers show the
 * message in Malay or English. "message" (English) is always included.
 */
final class Warnings
{
    public const MESSAGES = [
        'model_provisional' => [
            'en' => 'Model :model is provisional: calibrated on non-Malaysian public data or not calibrated at all',
            'ms' => 'Model :model adalah sementara: dikalibrasi dengan data awam luar negara, atau belum dikalibrasi',
        ],
        'ratings_default' => [
            'en' => ':field not given: every factor rated 3 (average)',
            'ms' => ':field tidak diberi: setiap faktor dinilai 3 (purata)',
        ],
        'ratings_partial_default' => [
            'en' => ':field: no rating for :factors, rated 3 (average)',
            'ms' => ':field: tiada penilaian untuk :factors, dinilai 3 (purata)',
        ],
        'loc_after_code' => [
            'en' => 'LOC-based estimates describe a finished system; they are not suitable for quoting before the code exists',
            'ms' => 'Anggaran berasaskan LOC menggambarkan sistem yang sudah siap; ia tidak sesuai untuk sebut harga sebelum kod wujud',
        ],
        'size_extrapolation' => [
            'en' => 'Size :size is outside the range the model was calibrated on (:min-:max :unit); the estimate is an extrapolation',
            'ms' => 'Saiz :size di luar julat data kalibrasi model (:min-:max :unit); anggaran ini ialah ekstrapolasi',
        ],
        'value_years_default' => [
            'en' => 'value.years not given: assumed :years years of benefit',
            'ms' => 'value.years tidak diberi: diandaikan manfaat selama :years tahun',
        ],
        'value_rate_default' => [
            'en' => 'value.discount_rate not given: assumed :rate',
            'ms' => 'value.discount_rate tidak diberi: diandaikan :rate',
        ],
        'margin_default' => [
            'en' => 'pricing.margin not given: assumed :margin',
            'ms' => 'pricing.margin tidak diberi: diandaikan :margin',
        ],
        'capture_default' => [
            'en' => 'pricing.value_capture not given: assumed the client pays :low-:high of the value',
            'ms' => 'pricing.value_capture tidak diberi: diandaikan pelanggan membayar :low-:high daripada nilai',
        ],
        'no_value' => [
            'en' => 'No value given: the price range is cost-based only',
            'ms' => 'Tiada nilai diberi: julat harga hanya berasaskan kos',
        ],
        'effort_multiplier_input' => [
            'en' => 'Effort was multiplied by :multiplier: your own assumption, not from data',
            'ms' => 'Usaha didarab dengan :multiplier: andaian anda sendiri, bukan daripada data',
        ],
        'own_projects' => [
            'en' => 'Hours are set by your own past projects (:n), not by the model. A few projects are a small sample, so the range stays wide',
            'ms' => 'Jam kerja ditetapkan oleh projek lepas anda sendiri (:n), bukan oleh model. Beberapa projek ialah sampel kecil, jadi julat kekal lebar',
        ],
        'cash_share_default' => [
            'en' => 'Every hour saved is counted as real cash for the client. If only part of it becomes cash, enter that share: the price is easier to defend',
            'ms' => 'Setiap jam yang dijimatkan dikira sebagai wang tunai sebenar bagi pelanggan. Jika hanya sebahagian menjadi tunai, masukkan peratusnya: harga lebih mudah dipertahankan',
        ],
        'scope_cost_conflict' => [
            'en' => 'The cost includes ":item", but the scope says it is not included in the price',
            'ms' => 'Kos merangkumi ":item", tetapi skop menyatakan ia tidak termasuk dalam harga',
        ],
        'value_price_below_floor' => [
            'en' => 'The value-based price is below the cost floor: the project may not be viable at a price the client would accept',
            'ms' => 'Harga berasaskan nilai lebih rendah daripada lantai kos: projek mungkin tidak berdaya maju pada harga yang sanggup dibayar pelanggan',
        ],
        'value_below_floor' => [
            'en' => 'The stated value to the client is below the cost floor',
            'ms' => 'Nilai kepada pelanggan yang dinyatakan lebih rendah daripada lantai kos',
        ],
    ];

    /**
     * @param list<array{code: string, params: array<string, string|int|float>, message: string}> $list
     * @param array<string, string|int|float> $params
     */
    public static function add(array &$list, string $code, array $params = []): void
    {
        $list[] = ['code' => $code, 'params' => $params, 'message' => self::format($code, $params, 'en')];
    }

    /** @param array<string, string|int|float> $params */
    public static function format(string $code, array $params, string $lang): string
    {
        $template = self::MESSAGES[$code][$lang] ?? self::MESSAGES[$code]['en'] ?? $code;
        $replace = [];
        foreach ($params as $k => $v) {
            $replace[":$k"] = (string) $v;
        }
        // Longest keys first so :min is not replaced inside :minimum.
        uksort($replace, static fn ($a, $b) => strlen($b) <=> strlen($a));
        return strtr($template, $replace);
    }
}
