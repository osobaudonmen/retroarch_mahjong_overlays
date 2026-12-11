---
name: overlay-generator
description: 新規麻雀ゲームの牌レイアウトを採寸し、RetroArch用カスタムオーバーレイ（overlays/mahjong/mahjong_<rom>.cfg）を生成するスキル。普段は高速な WSL 版 RetroArch を使用し、Android 固有の確認時は AVD + adb も利用可能。「オーバーレイ生成を開いて」で専用UIを開く。
---

# RetroArch 麻雀オーバーレイ生成スキル（採寸・生成・UI）

新規ゲームの牌レイアウトを採寸し、`templates/mahjong/games.json` を更新して `overlays/mahjong/mahjong_<rom>.cfg` を生成するスキルです。

関連ファイル:
- 設計・改善提案: [docs/ai_overlay_automation_and_improvements.md](../../../docs/ai_overlay_automation_and_improvements.md)
- 定義データ: [templates/mahjong/games.json](../../../templates/mahjong/games.json)
- 採寸・生成UI: [tools/overlay_generator.html](../../../tools/overlay_generator.html)
- ローカル設定: `config/avd.local.json`（存在しない場合は [config/avd.example.json](../../../config/avd.example.json) を参照）

---

## 安全ルール

- ROM ディレクトリ（`config/avd.local.json` の `rom_dir_host` 等）は **完全に読み取り専用（非破壊）** として扱い、変更・削除しないこと。
- 個人の `~/.config/retroarch/retroarch.cfg` は書き換えず、一時設定は `/tmp/` に作成して `--appendconfig` で渡すこと（必ず `config_save_on_exit = "false"` を含めること）。

---

## トリガー 1: 「オーバーレイ生成を開いて」

ユーザーが「オーバーレイ生成を開いて」等と指示した場合は、[`tools/overlay_generator.html`](../../../tools/overlay_generator.html) をローカル配信してブラウザで開きます。

```bash
python3 -m http.server 8765 --directory tools
# -> http://localhost:8765/overlay_generator.html
```

---

## トリガー 2: 新規ゲームの採寸・生成（標準: WSL 版 RetroArch）

対象 ROM 名（例: `minasan`）が指定されたら、高速な WSL 版 `/usr/bin/retroarch` を優先して使用します。

### 1. 一時設定の作成と RetroArch 起動

```bash
mkdir -p /tmp/ra_screenshots
cat <<'EOF' > /tmp/ra_measure.cfg
video_driver = "gl"
input_driver = "sdl2"
input_overlay_enable = "false"
config_save_on_exit = "false"
screenshot_directory = "/tmp/ra_screenshots"
pause_nonactive = "false"
video_fullscreen = "false"
video_window_custom_size_enable = "true"
video_windowed_position_width = "854"
video_windowed_position_height = "534"
video_window_save_positions = "false"
video_font_enable = "false"
notification_show_screenshot = "false"
notification_show_fast_forward = "false"
notification_show_autoconfig = "false"
notification_show_config_override_load = "false"
menu_show_load_content_animation = "false"
EOF
```

- FBNeo: `WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 retroarch -L ~/.config/retroarch/cores/fbneo_libretro.so --appendconfig /tmp/ra_measure.cfg <ROM_DIR>/fbneo/<rom>.7z`
- MAME: `WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 retroarch -L ~/.config/retroarch/cores/mame_libretro.so --appendconfig /tmp/ra_measure.cfg <ROM_DIR>/mame/<rom>.7z`

> [!NOTE]
> `WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11` と `input_driver = "sdl2"` の組み合わせにすることで、`xdotool search --pid "$RA_PID"` でのウィンドウID取得、`xdotool keydown/keyup`（120ms 押下）によるキー入力、および `import -window "$WID"` での撮影が安定します。

#### オプション: `Xvfb` バックグラウンド実行（ユーザー指定時・管理メニュー選択時）

デスクトップにウィンドウを出さず裏で実行したい場合（別作業と並行したい場合）は、`Xvfb` 仮想ディスプレイを使用します：

```bash
Xvfb :99 -screen 0 854x534x24 -nolisten tcp > /tmp/xvfb.log 2>&1 &
XVFB_PID=$!
sleep 1

DISPLAY=:99 WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 LIBGL_ALWAYS_SOFTWARE=1 \
  retroarch -L ~/.config/retroarch/cores/mame_libretro.so \
  --appendconfig /tmp/ra_measure.cfg <ROM_DIR>/mame/<rom>.7z &
RA_PID=$!

WID=$(DISPLAY=:99 xdotool search --pid "$RA_PID" | head -n 1)
DISPLAY=:99 xdotool windowfocus --sync "$WID"
# キー送信・撮影もすべて DISPLAY=:99 を付けて実行する
DISPLAY=:99 import -window "$WID" /tmp/<rom>_raw.png

# 終了時は RetroArch と Xvfb の両方を終了する
kill -9 $RA_PID $XVFB_PID 2>/dev/null || true
```

### 2. 対局画面のスクリーンショット取得

1. `xdotool windowactivate --sync "$WID"` のうえ、コイン投入（`5` キー）→ スタート（`1` キー）を `keydown` → `sleep 0.12` → `keyup` で送り、配牌画面（手牌13枚＋ツモ牌1枚）まで進める（`BET` 必須ゲームは `3` 等も併用）。
2. `import -window "$WID" /tmp/<rom>_raw.png` で `854x534` の画面を直接撮影する（必要に応じて `tools/screen.png` へもコピーする）。
3. 撮影完了後は `retroarch` プロセスを終了する。

### 3. 座標採寸と `games.json` 更新

取得したスクリーンショット（`854x534` の場合、4:3 描画領域は `ox = 71, vw = 712, vh = 534`）を PHP GD 等でピクセル解析（または [`tools/overlay_generator.html`](../../../tools/overlay_generator.html) で手動調整）し、正規化座標（`0.0〜1.0`）を算出します：
- `ax`: A牌（手牌左端）の左辺 X
- `ay`: A牌の上辺 Y
- `w`: 1牌の幅（`(M牌右端X - A牌左端X) / 13`）
- `h`: 1牌の高さ（`BOTTOM - TOP`）
- `nx`: N牌（ツモ牌）の左辺 X（上段に配置される場合は `ny` に上辺 Y を指定）
- `buttons`: 画面表示や MAME/FBNeo 入力定義から `["bet"]`, `["ff"]` 等の要否を判定
- **`pai_buttons`（ボタン重なり回避）**: 左右列の機能ボタン（`chi`, `pon`, `kan`, `extra0`, `reach`, `z`、各半径 `0.05×0.04`）が `tN`（特に `ny` 指定時）や重要 UI と重なる場合は、`pai_buttons` で空き領域（例: `extra0` 未使用時に `reach: [0.94, 0.4]`, `z: [0.94, 0.5]` へ詰める等）へ退避する。非4:3比率（縦2画面等）のビューポート算出式や、サブ LCD 搭載筐体での採寸対象選定も含め、汎用調整ノウハウは [docs/ai_overlay_automation_and_improvements.md](../../../docs/ai_overlay_automation_and_improvements.md) 第5章を参照。

[`templates/mahjong/games.json`](../../../templates/mahjong/games.json) に追記して生成を実行します：

```bash
make mahjong
```

### 4. メタデータ判定と詳細ページ生成（必要時）

採寸・動作確認の過程で、以下の項目を判定します（詳細は `overlay-manager` スキルも参照）：
1. **ゲームパッド対応判定**: パッドで操作可能な場合はオーバーレイ不要のため `templates/mahjong/game_meta.json` に `status: "excluded"` を記録する。
2. **対戦（2画面）モード判定**: 1画面表示への切替手順が必要な場合は `dual_screen: true` とし、`docs/games/<rom>.md`・`docs/games/<rom>.en.md` に手順（MAME / FBNeo）を記載する。
3. **特殊キー過不足の3分類**:
   - 完全プレイ可能 → `complete`（`✅`）
   - 一部操作不可・要設定だがプレイ可能 → `limited`（`⚠️`）＋詳細ページに制約を記載
   - プレイ不可 → `unplayable`（`❌`）＋詳細ページに理由を記載
4. 制約・手順・プレイ不可理由がある場合は `templates/mahjong/game_meta.json` と `docs/games/<rom>.md` / `.en.md` を作成し、`make readme_mame`（または `make readme_fbneo`）で日英一覧を更新する。

生成後は `overlay-verify` スキルの手順で実画面上の位置ズレを確認してください。

---

## オプション: Android AVD + adb を使う場合

Android 環境での取得が必要な場合は `config/avd.local.json`（または `~/.config/retroarch_custom_overlays/avd.json`）からパスと `avd_name` を読み込みます。

- **表示モード（デフォルト）**: `cmd.exe /c "cd /d <ANDROID_EMULATOR_DIR> && emulator.exe -avd <AVD_NAME>" < /dev/null`
- **ヘッドレスモード**: 上記に `-no-window -no-audio -gpu swiftshader_indirect` を付与
- **横向き固定**:
  ```bash
  adb.exe shell settings put system accelerometer_rotation 0
  adb.exe shell settings put system user_rotation 1
  ```
- **スクリーンショット取得**: `adb.exe exec-out screencap -p > tools/screen.png`
