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
mkdir -p /tmp/ra_screenshots /tmp/empty_xdg
cat <<'EOF' > /tmp/ra_measure.cfg
video_driver = "gl"
input_driver = "x"
video_scale = "2.0"
input_overlay_enable = "false"
config_save_on_exit = "false"
network_cmd_enable = "true"
network_cmd_port = "55355"
screenshot_directory = "/tmp/ra_screenshots"
pause_nonactive = "false"
video_fullscreen = "false"
video_font_enable = "false"
notification_show_screenshot = "false"
notification_show_fast_forward = "false"
notification_show_autoconfig = "false"
notification_show_config_override_load = "false"
menu_show_load_content_animation = "false"
EOF
```

- FBNeo: `env -u WAYLAND_DISPLAY XDG_RUNTIME_DIR=/tmp/empty_xdg retroarch -L ~/.config/retroarch/cores/fbneo_libretro.so --appendconfig /tmp/ra_measure.cfg <ROM_DIR>/fbneo/<rom>.7z`
- MAME: `env -u WAYLAND_DISPLAY XDG_RUNTIME_DIR=/tmp/empty_xdg retroarch -L ~/.config/retroarch/cores/mame_libretro.so --appendconfig /tmp/ra_measure.cfg <ROM_DIR>/mame/<rom>.7z`

> [!NOTE]
> `env -u WAYLAND_DISPLAY XDG_RUNTIME_DIR=/tmp/empty_xdg` で X11 経由に固定すると、`xdotool search --name "RetroArch"` でウィンドウを検出して `Shift_R`（Coin）・`Return`（Start）・`a` 等を自動送信できます。

### 2. 対局画面のスクリーンショット取得

1. コイン投入（`5` キー）→ スタート（`1` キー）で配牌画面（手牌13枚＋ツモ牌1枚）まで進める。
2. `F8` キーまたは UDP ネットワークコマンドでスクリーンショットを取得し、`tools/screen.png` へコピーする（無出力スキップ対策として、ファイル生成を確認しながら間隔を空けて最大3回リトライする）：
   ```bash
   python3 -c '
   import glob, socket, time
   before = set(glob.glob("/tmp/ra_screenshots/*.png"))
   s = socket.socket(socket.AF_INET, socket.SOCK_DGRAM)
   for wait in (0.5, 1.0, 1.5):
       s.sendto(b"SCREENSHOT\n", ("127.0.0.1", 55355))
       time.sleep(wait)
       if set(glob.glob("/tmp/ra_screenshots/*.png")) - before:
           break
   '
   ```

### 3. 座標採寸と `games.json` 更新

取得したスクリーンショットを解析（または [`tools/overlay_generator.html`](../../../tools/overlay_generator.html) で手動調整）し、正規化座標（`0.0〜1.0`）を算出します：
- `ax`: A牌（手牌左端）の左辺 X
- `ay`: A牌の上辺 Y
- `w`: 1牌の幅（`(M牌右端X - A牌左端X) / 13`）
- `h`: 1牌の高さ（`BOTTOM - TOP`）
- `nx`: N牌（ツモ牌）の左辺 X
- `buttons`: 画面表示や MAME/FBNeo 入力定義から `["bet"]`, `["ff"]` 等の要否を判定

[`templates/mahjong/games.json`](../../../templates/mahjong/games.json) に追記して生成を実行します：

```bash
make mahjong
```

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
