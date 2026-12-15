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

$buttonSpecMap = [
    'bet'   => ['retrok_num3',      'bet.png'],
    'ff'    => ['retrok_y',         'ff.png'],
    'lc'    => ['retrok_ralt',      'lc.png'],
    'score' => ['retrok_rctrl',     'score.png'],
    'wup'   => ['retrok_rshift',    'wup.png'],
    'big'   => ['retrok_return',    'big.png'],
    'small' => ['retrok_backspace', 'small.png'],
];

foreach ($games as $name => $pos) {
    $ny = isset($rawGames[$name]['ny']) ? (float)$rawGames[$name]['ny'] : null;
    $nw = isset($rawGames[$name]['nw']) ? (float)$rawGames[$name]['nw'] / 2 : null;
    $nh = isset($rawGames[$name]['nh']) ? (float)$rawGames[$name]['nh'] / 2 : null;
    $nxCenter = ($nw !== null && isset($rawGames[$name]['nx'])) ? (float)$rawGames[$name]['nx'] + $nw : $pos[6];
    $overlay1 = createOverlay(1, $pos[0], $pos[1], $pos[2], $pos[3], $pos[4], $pos[5], $nxCenter, $ny, $nw, $nh);
    $overlay4 = createOverlay(4, $pos[0], $pos[1], $pos[2], $pos[3], $pos[4], $pos[5], $nxCenter, $ny, $nw, $nh);
    $cfg = str_replace(['%OVERLAY1%', '%OVERLAY4%'], [$overlay1, $overlay4], $tmpl);

    // Collect ordered active special button keys
    $activeKeys = [];
    foreach ($buttonSpecMap as $bKey => $spec) {
        if (in_array($bKey, $rawGames[$name]['buttons'] ?? [], true)) {
            $activeKeys[] = $bKey;
        }
    }
    $extraCount = count($activeKeys);
    $isCompact = $extraCount > 3;

    // Compact layout adjustments when > 3 extra buttons
    if ($isCompact) {
        // Landscape A-N compact (y=0.12..0.48, pitch 0.06, radius y=0.025)
        for ($i = 0; $i < 7; $i++) {
            $yL = sprintf('0.%02d', 12 + $i * 6);
            $oldY = sprintf('0.%02d', 14 + $i * 8);
            $cL = chr(ord('a') + $i);
            $cR = chr(ord('h') + $i);
            $cfg = str_replace(
                "\"retrok_{$cL},0.04,{$oldY},rect,0.03,0.04\"",
                "\"retrok_{$cL},0.04,{$yL},rect,0.03,0.025\"",
                $cfg
            );
            $cfg = str_replace(
                "\"retrok_{$cR},0.96,{$oldY},rect,0.03,0.04\"",
                "\"retrok_{$cR},0.96,{$yL},rect,0.03,0.025\"",
                $cfg
            );
        }
        // Landscape standard action buttons shifted down to 6-row grid (y=0.80..0.96, radius y=0.032)
        $cfg = str_replace(
            [
                '"retrok_space,0.06,0.78,rect,0.05,0.04"',
                '"retrok_alt,0.06,0.86,rect,0.05,0.04"',
                '"retrok_ctrl,0.06,0.94,rect,0.05,0.04"',
                '"retrok_shift,0.94,0.86,rect,0.05,0.04"',
                '"retrok_z,0.94,0.94,rect,0.05,0.04"',
            ],
            [
                '"retrok_space,0.06,0.80,rect,0.05,0.032"',
                '"retrok_alt,0.06,0.88,rect,0.05,0.032"',
                '"retrok_ctrl,0.06,0.96,rect,0.05,0.032"',
                '"retrok_shift,0.94,0.88,rect,0.05,0.032"',
                '"retrok_z,0.94,0.96,rect,0.05,0.032"',
            ],
            $cfg
        );
        // Pai / Pai2 standard buttons compact (6 rows y=0.24..0.69, radius 0.045,0.035)
        $compactPaiDefaults = [
            'chi'    => '0.06,0.51',
            'pon'    => '0.06,0.60',
            'kan'    => '0.06,0.69',
            'extra0' => '0.94,0.51',
            'reach'  => '0.94,0.60',
            'z'      => '0.94,0.69',
        ];
        $cfg = str_replace(',rect,0.05,0.04"', ',rect,0.045,0.035"', $cfg);
    } else {
        $compactPaiDefaults = $defaultPaiButtons;
    }

    $btnOverrides = $rawGames[$name]['pai_buttons'] ?? [];
    foreach ($compactPaiDefaults as $btnKey => $defaultPos) {
        $posStr = isset($btnOverrides[$btnKey])
            ? sprintf('%0.2f,%0.2f', $btnOverrides[$btnKey][0], $btnOverrides[$btnKey][1])
            : $defaultPos;
        $cfg = str_replace('%POS_' . strtoupper($btnKey) . '%', $posStr, $cfg);
    }

    if (!$isDebug) {
        $cfg = preg_replace('/### BEGIN DEBUG.+?### END DEBUG/s', '', $cfg);
    }

    // Slot coordinate tables for extra buttons per layer
    $landscapeCompactSlots = [
        'bet'   => '0.94,0.80,rect,0.05,0.032',
        'ff'    => '0.06,0.72,rect,0.05,0.032',
        'lc'    => '0.94,0.72,rect,0.05,0.032',
        'score' => '0.06,0.64,rect,0.05,0.032',
        'wup'   => '0.94,0.64,rect,0.05,0.032',
        'small' => '0.06,0.56,rect,0.05,0.032',
        'big'   => '0.94,0.56,rect,0.05,0.032',
    ];
    $landscapeSimpleSlots = [
        '0.94,0.78,rect,0.05,0.04',
        '0.06,0.70,rect,0.05,0.04',
        '0.94,0.70,rect,0.05,0.04',
    ];
    $portraitSlots = [
        'small' => '0.10,0.86,rect,0.08,0.04',
        'big'   => '0.30,0.86,rect,0.08,0.04',
        'score' => '0.50,0.86,rect,0.08,0.04',
        'wup'   => '0.70,0.86,rect,0.08,0.04',
        'bet'   => '0.90,0.86,rect,0.08,0.04',
        'ff'    => ($extraCount > 5) ? '0.12,0.61,rect,0.08,0.035' : (in_array('bet', $activeKeys, true) ? '0.70,0.86,rect,0.08,0.04' : '0.90,0.86,rect,0.08,0.04'),
        'lc'    => ($extraCount > 5) ? '0.88,0.61,rect,0.08,0.035' : '0.50,0.86,rect,0.08,0.04',
    ];
    $paiCompactSlots = [
        'bet'   => '0.94,0.51,rect,0.045,0.035',
        'ff'    => '0.06,0.42,rect,0.045,0.035',
        'lc'    => '0.94,0.42,rect,0.045,0.035',
        'score' => '0.06,0.33,rect,0.045,0.035',
        'wup'   => '0.94,0.33,rect,0.045,0.035',
        'small' => '0.06,0.24,rect,0.045,0.035',
        'big'   => '0.94,0.24,rect,0.045,0.035',
    ];
    $paiSimpleSlots = [
        '0.94,0.40,rect,0.05,0.04',
        '0.06,0.30,rect,0.05,0.04',
        '0.94,0.30,rect,0.05,0.04',
    ];

    // Expand %EXTRA0:...% for each overlay section
    if ($extraCount === 0) {
        $cfg = preg_replace("/%EXTRA0:(.+?)%\n/s", '', $cfg);
    } elseif ($extraCount === 1) {
        $button = $buttonSpecMap[$activeKeys[0]];
        $cfg = preg_replace_callback(
            "/%EXTRA0:(.+?)%\n/s",
            fn ($m) => str_replace(['KEY', 'IMAGE'], $button, $m[1]),
            $cfg
        );
    } else {
        $cfg = preg_replace_callback(
            "/%EXTRA0:(.+?)%\n/s",
            function ($m) use (
                $activeKeys, $buttonSpecMap, $isCompact, $btnOverrides,
                $landscapeCompactSlots, $landscapeSimpleSlots,
                $portraitSlots, $paiCompactSlots, $paiSimpleSlots
            ) {
                $block = $m[1];
                $isOverlay0 = str_contains($block, 'overlay0_');
                $isOverlay3 = str_contains($block, 'overlay3_');
                $isOverlay1 = str_contains($block, 'overlay1_');
                $prefix = $isOverlay0 ? 'overlay0' : ($isOverlay3 ? 'overlay3' : ($isOverlay1 ? 'overlay1' : 'overlay4'));
                $baseIdx = ($isOverlay0 || $isOverlay3) ? 26 : 25;

                $out = '';
                foreach ($activeKeys as $idx => $bKey) {
                    [$keyName, $imgName] = $buttonSpecMap[$bKey];
                    $dIdx = $baseIdx + $idx;
                    if ($isOverlay0) {
                        $geom = $isCompact ? $landscapeCompactSlots[$bKey] : $landscapeSimpleSlots[$idx];
                    } elseif ($isOverlay3) {
                        $geom = $portraitSlots[$bKey];
                    } else {
                        if ($idx === 0 && isset($btnOverrides['extra0'])) {
                            $geom = sprintf('%0.2f,%0.2f,rect,%s', $btnOverrides['extra0'][0], $btnOverrides['extra0'][1], $isCompact ? '0.045,0.035' : '0.05,0.04');
                        } elseif (isset($btnOverrides[$bKey])) {
                            $geom = sprintf('%0.2f,%0.2f,rect,%s', $btnOverrides[$bKey][0], $btnOverrides[$bKey][1], $isCompact ? '0.045,0.035' : '0.05,0.04');
                        } else {
                            $geom = $isCompact ? $paiCompactSlots[$bKey] : $paiSimpleSlots[$idx];
                        }
                    }
                    $out .= "{$prefix}_desc{$dIdx} = \"{$keyName},{$geom}\"\n";
                    $out .= "{$prefix}_desc{$dIdx}_overlay = {$imgName}\n";
                }
                return $out;
            },
            $cfg
        );
    }

    $cfg = preg_replace_callback(
        '/%NUM:(\d+)%/',
        fn ($m) => $m[1] + $extraCount,
        $cfg
    );

    $file = "mahjong_$name.cfg";
    echo "$file\n";
    file_put_contents($file, $cfg);
}

function createOverlay($n, $ox, $dx, $oy, $dy, $w, $h, $nx, $ny = null, $nw = null, $nh = null)
{
    $text = '';
    for ($i = 0; $i < 14; $i++) {
        $tileW = ($i === 13 && $nw !== null) ? $nw : $w;
        $tileH = ($i === 13 && $nh !== null) ? $nh : ($h === 0 ? 1.0 - $oy : $h);
        $text .= sprintf(
            "overlay%d_desc%d = \"retrok_%s,%0.6f,%0.6f,rect,%0.6f,%0.6f\"\n",
            $n,
            $i,
            chr(ord('a') + $i),
            $i === 13 && $nx !== 0 ? $nx : $ox + $dx * $i,
            $i === 13 && $ny !== null ? $ny + $tileH : $oy + $dy * $i,
            $tileW,
            $tileH
        );
    }
    return $text;
}
