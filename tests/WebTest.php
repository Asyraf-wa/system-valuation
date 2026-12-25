<?php

declare(strict_types=1);

// End-to-end: start PHP's built-in server on public/ and walk through the pages like a browser
// (cookies, CSRF token, redirects). Contributions go to a temporary folder.

final class WebClient
{
    private string $cookie = '';

    public function __construct(public readonly string $base)
    {
    }

    /** @return array{status: int, headers: array<string, string>, body: string} */
    public function request(string $method, string $path, array $form = []): array
    {
        $headers = "Accept-Language: ms\r\n" . ($this->cookie !== '' ? "Cookie: {$this->cookie}\r\n" : '');
        $content = '';
        if ($method === 'POST') {
            $content = http_build_query($form);
            $headers .= "Content-Type: application/x-www-form-urlencoded\r\n";
        }
        $ctx = stream_context_create(['http' => ['method' => $method, 'header' => $headers, 'content' => $content,
            'follow_location' => 0, 'ignore_errors' => true, 'timeout' => 20]]);
        $body = (string) @file_get_contents($this->base . $path, false, $ctx);
        $status = 0;
        $out = [];
        foreach ($http_response_header ?? [] as $h) {
            if (preg_match('#^HTTP/\S+ (\d+)#', $h, $m)) {
                $status = (int) $m[1];
            } elseif (str_contains($h, ':')) {
                [$k, $v] = explode(':', $h, 2);
                $out[strtolower(trim($k))] = trim($v);
                if (strtolower(trim($k)) === 'set-cookie') {
                    $pair = explode(';', trim($v))[0];
                    $name = explode('=', $pair)[0];
                    $jar = array_filter(explode('; ', $this->cookie), fn ($c) => $c !== '' && !str_starts_with($c, "$name="));
                    $jar[] = $pair;
                    $this->cookie = implode('; ', $jar);
                }
            }
        }
        return ['status' => $status, 'headers' => $out, 'body' => $body];
    }

    public function token(string $html): string
    {
        preg_match('/name="_token" value="([a-f0-9]+)"/', $html, $m);
        return $m[1] ?? '';
    }
}

/** PHP prints errors as "<b>Warning</b>:  …" in HTML, or "Warning: …" as text. */
function assert_no_php_error(string $body, string $where): void
{
    assert_true(!preg_match('~(<b>)?(Fatal error|Warning|Notice|Deprecated)(</b>)?:\s~', $body), "PHP error on $where");
}

$root = dirname(__DIR__);
$dir = sys_get_temp_dir() . '/sv-web-test-' . bin2hex(random_bytes(4));
$port = 18000 + random_int(0, 999);
$proc = proc_open([PHP_BINARY, '-S', "127.0.0.1:$port", 'router.php'], [1 => ['file', '/dev/null', 'w'], 2 => ['file', '/dev/null', 'w']], $pipes, "$root/public",
    array_merge(getenv(), ['SV_CONTRIBUTIONS_DIR' => $dir, 'SV_RATE_LIMIT' => '2', 'SV_EVALUATION_FILE' => __DIR__ . '/fixtures/evaluation-synthetic.json']));
register_shutdown_function(static function () use ($proc, $dir): void {
    if (is_resource($proc)) {
        proc_terminate($proc);
    }
    exec('rm -rf ' . escapeshellarg($dir));
});
for ($i = 0; $i < 50 && !@fsockopen('127.0.0.1', $port); $i++) {
    usleep(100000);
}
$base = "http://127.0.0.1:$port/";

return [
    'every page loads in Malay and English without PHP errors' => function () use ($base): void {
        $c = new WebClient($base);
        foreach (['index.php', 'estimate.php', 'report.php', 'contribute.php', 'methods.php', 'models.php', 'privacy.php'] as $p) {
            foreach (['ms', 'en'] as $lang) {
                $r = $c->request('GET', "$p?lang=$lang");
                assert_same(200, $r['status'], "$p ($lang)");
                assert_no_php_error($r['body'], "$p ($lang)");
                assert_true(str_contains($r['body'], '<html lang="' . $lang . '"'), "$p language $lang");
            }
        }
        assert_same(404, $c->request('GET', 'includes/config.php')['status'], 'private folder blocked');
        // The worked example on the methods page uses the engine's own numbers.
        $methods = $c->request('GET', 'methods.php?lang=ms')['body'];
        foreach (['Contoh kiraan: sistem tempahan bilik', '1 × 1 + 3 × 3 = 10', '46.3 × 20', 'RM 30,293'] as $needle) {
            assert_true(str_contains($methods, $needle), "methods example shows $needle");
        }
        // Local accuracy (F16), from the synthetic fixture: it must be flagged as test data.
        $models = $c->request('GET', 'models.php?lang=ms')['body'];
        foreach (['Ketepatan pada projek Malaysia', 'Data ujian sahaja', '60 projek dinilai', '×0.65', 'selang 95% ×0.50 hingga ×0.84'] as $needle) {
            assert_true(str_contains($models, $needle), "models page shows $needle");
        }
    },
    'estimate form: errors shown, then a valid estimate redirects to the report' => function () use ($base): void {
        $c = new WebClient($base);
        $page = $c->request('GET', 'estimate.php?lang=ms');
        $token = $c->token($page['body']);
        $bad = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'size_method' => 'ucp']);
        assert_same(200, $bad['status']);
        assert_true(str_contains($bad['body'], 'Medan ini wajib.'), 'Malay field error');
        $ok = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'project_name' => 'Ujian', 'build_category' => 'traditional',
            'size_method' => 'ucp', 'actors_complex' => '2', 'usecases_average' => '6', 'rate_low' => '50', 'rate_high' => '80',
            'benefit_type' => 'money', 'money_low' => '50000', 'money_high' => '90000', 'confidence_pct' => '80']);
        assert_same(303, $ok['status']);
        assert_same('report.php', $ok['headers']['location'] ?? '');
        $report = $c->request('GET', 'report.php');
        assert_no_php_error($report['body'], 'report');
        foreach (['Ujian', 'Harga cadangan', 'Cara ia dikira', 'Ringkasnya', 'Kos membina sistem ini kira-kira', 'Cara membaca carta ini', 'Cetak atau simpan PDF', 'sv-print-head', 'Dibuat dengan Costra', 'Apa yang anda masukkan', 'Kadar sejam', 'size.ucp.total', 'ucp-karner'] as $needle) {
            assert_true(str_contains($report['body'], $needle), "report shows $needle");
        }
        assert_true(str_contains($report['body'], 'id="estimate-input"'), 'input embedded for download');

        // List mode: named rows are counted on the server and shown in the report.
        $page = $c->request('GET', 'estimate.php?lang=ms');
        assert_true(str_contains($page['body'], 'Senaraikan mengikut nama'), 'list mode offered');
        $token = $c->token($page['body']);
        $empty = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'build_category' => 'traditional', 'size_method' => 'ucp',
            'ucp_entry' => 'list', 'usecase_name' => [''], 'usecase_type' => ['average'], 'rate_low' => '50']);
        assert_true(str_contains($empty['body'], 'Tambah sekurang-kurangnya satu tugas'), 'list needs a task');
        $listed = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'build_category' => 'traditional', 'size_method' => 'ucp',
            'ucp_entry' => 'list', 'actor_name' => ['Pelajar', 'Gerbang bayaran'], 'actor_type' => ['complex', 'simple'],
            'usecase_name' => ['Log masuk', 'Tempah bilik'], 'usecase_type' => ['simple', 'average'], 'rate_low' => '50']);
        assert_same(303, $listed['status']);
        $rep2 = $c->request('GET', 'report.php')['body'];
        assert_no_php_error($rep2, 'report (list mode)');
        foreach (['Apa yang dikira', 'Gerbang bayaran', 'Tempah bilik'] as $needle) {
            assert_true(str_contains($rep2, $needle), "list report shows $needle");
        }
        $edit = $c->request('GET', 'estimate.php?edit=1')['body'];
        assert_true(str_contains($edit, 'value="Tempah bilik"'), 'rows come back on edit');

        // AI speed-up: the user's own assumption shows on the report and comes back on edit.
        $fast = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'build_category' => 'ai_generated', 'ai_speedup' => '30',
            'size_method' => 'ucp', 'ucp_entry' => 'counts', 'usecases_average' => '5', 'rate_low' => '50']);
        assert_same(303, $fast['status']);
        $rep3 = $c->request('GET', 'report.php')['body'];
        assert_no_php_error($rep3, 'report (AI speed-up)');
        assert_true(str_contains($rep3, 'anggaran anda sendiri: 30% lebih cepat'), 'speed-up shown as own estimate');
        assert_true(str_contains($rep3, 'andaian anda sendiri, bukan daripada data'), 'speed-up warning shown');
        assert_true(str_contains($c->request('GET', 'estimate.php?edit=1')['body'], 'name="ai_speedup" inputmode="decimal" value="30"'), 'speed-up comes back on edit');

        // Extra costs, scope, own past projects and cash share.
        $common = ['_token' => $token, '_action' => 'calculate', 'build_category' => 'ai_assisted', 'size_method' => 'ucp', 'ucp_entry' => 'counts', 'usecases_average' => '5', 'rate_low' => '50',
            'own_name' => ['Projek lama'], 'own_size' => ['40'], 'own_hours' => ['400'], 'own_category' => ['ai_assisted']];
        $twice = $c->request('POST', 'estimate.php', $common + ['ai_speedup' => '30']);
        assert_same(200, $twice['status']);
        assert_true(str_contains($twice['body'], 'jamnya sudah merangkumi kesan AI.') && str_contains($twice['body'], 'value="Projek lama"'), 'double AI effect explained, row kept');
        $full = $c->request('POST', 'estimate.php', $common + ['extra_training' => '2500', 'scope_training' => 'excluded', 'scope_hosting' => 'excluded', 'scope_source_code' => 'included',
            'warranty_months' => '3', 'scope_notes' => 'Dua pusingan <b>pindaan</b>', 'maintenance_pct' => '10',
            'benefit_type' => 'time_saving', 'hours_low' => '3000', 'benefit_rate' => '30', 'cash_pct' => '0']);
        assert_same(303, $full['status']);
        $rep4 = $c->request('GET', 'report.php')['body'];
        assert_no_php_error($rep4, 'report (scope and extras)');
        foreach (['Apa yang diliputi harga', 'Yuran hosting, pelayan dan domain', '3 bulan pembetulan pepijat percuma', 'pindaan&lt;/b&gt;', 'RM 2,500', 'kira-kira 10.0 jam setiap use case point (model umum: 20)',
            'Kos merangkumi &quot;Latihan pengguna dan manual&quot;', 'Tunai sebenar: RM 0', 'bukan sebahagian daripada harga', 'Harga terendah yang menampung kos dan margin', 'effort.own_projects'] as $needle) {
            assert_true(str_contains($rep4, $needle), "scope report shows $needle");
        }
        assert_true(!str_contains($rep4, 'tidak diberi (tiada nilai dimasukkan)'), 'a zero ceiling is shown as RM 0, not as missing');
    },
    'example and JSON import open the report' => function () use ($base, $root): void {
        $c = new WebClient($base);
        $token = $c->token($c->request('GET', 'index.php')['body']);
        $r = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'example', 'example' => 'fp-vendor-project']);
        assert_same('report.php', $r['headers']['location'] ?? '');
        $json = (string) file_get_contents("$root/examples/ucp-student-project.json");
        $r = $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'import', 'json' => $json]);
        assert_same('report.php', $r['headers']['location'] ?? '');
        $rep = $c->request('GET', 'report.php')['body'];
        assert_true(str_contains($rep, '<h1 class="page-title">Sistem tempahan bilik kuliah (contoh)</h1>'), 'project name is the report title');
        $edit = $c->request('GET', 'estimate.php?edit=1');
        assert_true(str_contains($edit['body'], 'value="Sistem tempahan bilik kuliah (contoh)"'), 'edit refills the form');
    },
    'POST without the CSRF token is refused' => function () use ($base): void {
        $c = new WebClient($base);
        $c->request('GET', 'estimate.php');
        $r = $c->request('POST', 'estimate.php', ['_action' => 'example', 'example' => 'fp-vendor-project']);
        assert_true(($r['headers']['location'] ?? '') !== 'report.php', 'no redirect to the report without a token');
    },
    'contribution: validated, saved as JSON with a reference, honeypot saves nothing' => function () use ($base, $dir): void {
        $c = new WebClient($base);
        $token = $c->token($c->request('GET', 'contribute.php?lang=ms')['body']);
        $bad = $c->request('POST', 'contribute.php', ['_token' => $token, 'domain' => 'retail']);
        assert_true(str_contains($bad['body'], 'Saiz tiada'), 'size error');
        assert_true(str_contains($bad['body'], 'Kenyataan ini mesti dipersetujui'), 'consent error');
        $form = ['_token' => $token, 'contributor_type' => 'freelancer', 'client_type' => 'private_sme', 'domain' => 'retail', 'project_type' => 'new',
            'platform' => 'web', 'year_end' => '2025', 'duration_months' => '4', 'ai_code_share' => '11_50', 'usecases_average' => '6',
            'effort_hours' => '1200', 'effort_source' => 'timesheet', 'phases_covered' => ['req', 'build'], 'team_size_peak' => '3', 'confidence' => '4',
            'consent_read' => 'yes', 'consent_voluntary' => 'yes', 'consent_right_to_share' => 'yes', 'consent_use' => 'yes'];
        $hp = $c->request('POST', 'contribute.php', $form + ['website' => 'http://spam.example']);
        assert_same(303, $hp['status']);
        assert_same([], glob("$dir/*.json") ?: [], 'honeypot saves nothing');
        // Attach an estimate with names in it: the names must not be saved.
        $c->request('POST', 'estimate.php', ['_token' => $token, '_action' => 'calculate', 'project_name' => 'RahsiaSatu', 'build_category' => 'traditional', 'size_method' => 'ucp', 'ucp_entry' => 'counts',
            'usecases_average' => '5', 'rate_low' => '50', 'own_name' => ['RahsiaDua'], 'own_size' => ['40'], 'own_hours' => ['400'], 'own_category' => ['traditional'], 'scope_notes' => 'RahsiaTiga']);
        $ok = $c->request('POST', 'contribute.php', $form + ['attach_estimate' => '1']);
        assert_same(303, $ok['status']);
        $thanks = $c->request('GET', 'contribute.php');
        assert_true((bool) preg_match('/C-\d{8}-[0-9A-F]{8}/', $thanks['body'], $m), 'reference shown');
        $files = glob("$dir/*.json") ?: [];
        assert_same(1, count($files));
        $doc = json_decode((string) file_get_contents($files[0]), true);
        assert_same($m[0], $doc['reference']);
        assert_true(isset($doc['estimate_input']['own_projects'][0]['size']), 'estimate attached');
        assert_true(!str_contains((string) json_encode($doc), 'Rahsia'), 'names and notes are dropped');
        assert_same('ai_assisted', $doc['record']['build_category']);
        assert_same('req;build', $doc['record']['phases_covered']);
        assert_same(false, $doc['consent']['consent_open_publish']);
        assert_true(!isset($doc['record']['contact_email']), 'no email field');
        assert_same("Require all denied\n", (string) @file_get_contents("$dir/.htaccess"), 'folder refuses web access');

        // Spam guard (SV_RATE_LIMIT=2 for this server): the third save in an hour is refused.
        assert_same(303, $c->request('POST', 'contribute.php', $form)['status']);
        $third = $c->request('POST', 'contribute.php', $form);
        assert_same(200, $third['status']);
        assert_true(str_contains($third['body'], 'Terlalu banyak sumbangan'), 'rate limit message');
        assert_same(2, count(glob("$dir/*.json") ?: []));
        $hits = glob("$dir/.ratelimit/*.json") ?: [];
        assert_same(1, count($hits));
        assert_true(!str_contains(basename($hits[0]) . file_get_contents($hits[0]), '127.0.0.1'), 'no IP address stored');
    },
];
