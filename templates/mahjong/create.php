<?php

$isDebug = 'debug' === ($argv[2] ?? null);
printf("debug = %s\n", $isDebug ? 'true' : 'false');

$tmpl = file_get_contents(__DIR__ . '/mahjong.tmpl');

require_once __DIR__ . '/load_games.php';
$rawGames = json_decode(file_get_contents(__DIR__ . '/games.json'), true, 512, JSON_THROW_ON_ERROR);
$games = loadMahjongGames(__DIR__ . '/games.json');

$defaultPaiButtons = [
    'chi'    => '0.06,0.40',
    'pon'    => '0.06,0.50',
    'kan'    => '0.06,0.60',
    'extra0' => '0.94,0.40',
    'reach'  => '0.94,0.50',
    'z'      => '0.94,0.60',
];

foreach ($games as $name => $pos) {
    $ny = isset($rawGames[$name]['ny']) ? (float)$rawGames[$name]['ny'] : null;
    $overlay1 = createOverlay(1, $pos[0], $pos[1], $pos[2], $pos[3], $pos[4], $pos[5], $pos[6], $ny);
    $overlay4 = createOverlay(4, $pos[0], $pos[1], $pos[2], $pos[3], $pos[4], $pos[5], $pos[6], $ny);
    $cfg = str_replace(['%OVERLAY1%', '%OVERLAY4%'], [$overlay1, $overlay4], $tmpl);

    $btnOverrides = $rawGames[$name]['pai_buttons'] ?? [];
    foreach ($defaultPaiButtons as $btnKey => $defaultPos) {
        $posStr = isset($btnOverrides[$btnKey])
            ? sprintf('%0.2f,%0.2f', $btnOverrides[$btnKey][0], $btnOverrides[$btnKey][1])
            : $defaultPos;
        $cfg = str_replace('%POS_' . strtoupper($btnKey) . '%', $posStr, $cfg);
    }
    if (!$isDebug) {
        $cfg = preg_replace('/### BEGIN DEBUG.+?### END DEBUG/s', '', $cfg);
    }

    $buttons = [];
    if (in_array('bet', $pos)) {
        $buttons[] = ['retrok_num3', 'bet.png'];
    }
    if (in_array('ff', $pos)) {
        $buttons[] = ['retrok_y', 'ff.png'];
    }

    $num = 0;
    for ($i = 0; $i < 1; $i++) {
        $pattern = "/%EXTRA$i:(.+?)%\n/s";
        if (array_key_exists($i, $buttons)) {
            $num++;
            $button = $buttons[$i];
            $cfg = preg_replace_callback(
                $pattern,
                function ($m) use ($button) {
                    return str_replace(
                        ['KEY', 'IMAGE'],
                        $button,
                        $m[1],
                    );
                },
                $cfg,
            );
        } else {
            $cfg = preg_replace($pattern, '', $cfg);
        }
    }

    $cfg = preg_replace_callback(
        '/%NUM:(\\d+)%/',
        fn ($m) => $m[1] + $num,
        $cfg,
    );

    $file = "mahjong_$name.cfg";
    echo "$file\n";
    file_put_contents($file, $cfg);
}

function createOverlay($n, $ox, $dx, $oy, $dy, $w, $h, $nx, $ny = null)
{
    $text = '';
    for ($i = 0; $i < 14; $i++) {
        $text .= sprintf(
            "overlay%d_desc%d = \"retrok_%s,%0.6f,%0.6f,rect,%0.6f,%0.6f\"\n",
            $n,
            $i,
            chr(ord('a') + $i),
            $i === 13 && $nx !== 0 ? $nx : $ox + $dx * $i,
            $i === 13 && $ny !== null ? $ny + $h : $oy + $dy * $i,
            $w,
            $h === 0 ? 1.0 - $oy : $h
        );
    }
    return $text;
}
