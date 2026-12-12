---
name: overlay-verify
description: 既存または生成済みの麻雀オーバーレイ（overlays/mahjong/mahjong_<rom>.cfg）を RetroArch 実画面に適用し、牌位置のズレやボタン過不足をテスト・動作確認するスキル。
---

# オーバーレイ動作確認・テストスキル

既存または新規生成した `overlays/mahjong/mahjong_<rom>.cfg` を RetroArch に適用し、表示・操作・レイヤー切替に問題がないか検証する **テスト専用スキル** です。

関連ファイル:
- 定義データ: [templates/mahjong/games.json](../../../templates/mahjong/games.json)
- テンプレート: [templates/mahjong/mahjong.tmpl](../../../templates/mahjong/mahjong.tmpl)
- 採寸・確認UI: [tools/overlay_generator.html](../../../tools/overlay_generator.html)

---

## 安全ルール

- ROM ディレクトリ（`config/avd.local.json` の `rom_dir_host` 等）は **完全に読み取り専用（非破壊）** として扱うこと。
- 個人の `~/.config/retroarch/retroarch.cfg` は書き換えず、一時設定は `/tmp/` に作成して `--appendconfig` で渡すこと（必ず `config_save_on_exit = "false"` を含めること）。
- ローカルの `saves/MAME/mame/cfg/<rom>.cfg` や `nvram/<rom>/` 等に非デフォルト設定が残っていると挙動が変わるため、異常時は設定がデフォルト状態になっているか確認し、必要に応じて一時的な `savefile_directory` 等を使ってデフォルト状態から検証すること。

---

## 1. WSL 版 RetroArch での実画面テスト（標準・高速）

### 一時オーバーレイと一時設定ファイルの作成

WSL XWayland 環境では `xdotool` のマウスクリックが RetroArch に届かず、キーボードでのレイヤー切替もコア／設定により動作しない場合があるため、`pai` レイヤー（`overlay1`）を最初から表示して検証するために **`overlay0_` と `overlay1_` をスワップした一時オーバーレイ**（`overlays/mahjong/_tmp_pai_<rom>.cfg`）を作成して指定します（検証後に必ず削除してください）。

```bash
python3 -c '
with open("overlays/mahjong/mahjong_<rom>.cfg") as f:
    text = f.read()
text = text.replace("overlay0_", "OVERLAYTMP_").replace("overlay1_", "overlay0_").replace("OVERLAYTMP_", "overlay1_")
with open("overlays/mahjong/_tmp_pai_<rom>.cfg", "w") as f:
    f.write(text)
'

cat <<EOF > /tmp/ra_verify.cfg
video_driver = "gl"
input_driver = "sdl2"
input_overlay_enable = "true"
input_overlay_enable_autopreferred = "false"
input_overlay = "$(pwd)/overlays/mahjong/_tmp_pai_<rom>.cfg"
input_overlay_opacity = "0.700000"
input_overlay_auto_scale = "false"
config_save_on_exit = "false"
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

> [!NOTE]
> - `input_overlay_auto_scale = "false"` は README の推奨設定（「オーバーレイの自動スケーリング」無効）を再現するための指定です。
> - `landscape` レイヤー（`overlay0`）自体を確認したい場合は、`input_overlay` に元の `overlays/mahjong/mahjong_<rom>.cfg` を直接指定してください。
> - **バックグラウンド実行（`Xvfb` 指定時）**: ユーザーが `Xvfb` を希望した場合は、`Xvfb :99 -screen 0 854x534x24 -nolisten tcp &` を起動し、RetroArch に `DISPLAY=:99 WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 LIBGL_ALWAYS_SOFTWARE=1` を付与、`xdotool`（`windowfocus --sync`）と `import` も `DISPLAY=:99` で実行して、終了時に `Xvfb` も停止してください。

### RetroArch の起動

- **FBNeo**:
  ```bash
  WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 \
    retroarch -L ~/.config/retroarch/cores/fbneo_libretro.so \
    --appendconfig /tmp/ra_verify.cfg \
    <ROM_DIR>/fbneo/<rom>.7z
  ```
- **MAME**:
  ```bash
  WAYLAND_DISPLAY="" SDL_VIDEODRIVER=x11 \
    retroarch -L ~/.config/retroarch/cores/mame_libretro.so \
    --appendconfig /tmp/ra_verify.cfg \
    <ROM_DIR>/mame/<rom>.7z
  ```

### チェック項目

1. **起動〜ツモ牌（N牌）表示**: `WID=$(xdotool search --name "RetroArch" | head -n 1)` でウィンドウを取得し、`xdotool keydown/keyup`（120ms 押下）でコイン投入（`5`）→ スタート（`1`）後、親または自番で **N牌（14枚目）が表示されている状態** まで進める。
2. **牌位置の一致（`pai` レイヤー）**: `import -window "$WID" reports/images/<rom>_pai_live.png` で実画面を撮影し、さらに `mahjong_<rom>.cfg` の `overlay1_desc*` 矩形を PHP GD 等で重畳した `reports/images/<rom>_pai_hitbox.png` を生成して、`tA.png`〜`tN.png` が14牌すべて（特に N牌含む）と一致していることを確認する。
3. **キー入力の動作確認（特殊キー中心）**:
   - **基本キー（省略可）**: `A`〜`N` の牌キー、Coin（`5`）、Start（`1`）などの基本キーは動作して当然のため、個別の実入力テストは省略し、スクリーンショット取得（配牌〜自摸の進行）や他の検証で副次的に確認できた結果のみレポートに記載する。
   - **特殊キー（重点確認）**: `BET`（`3`）、`F/F`（`y`）、`LAST CHANCE`、`W-UP`、`TAKE SCORE` など、`games.json` の `buttons` 等で個別に定義した特殊キーやタイトル固有の操作キーに絞って `xdotool keydown/keyup`（120ms 押下）で実入力の反応を確認する（特殊キーがないタイトルは省略可）。
   - **展開依存キー（確認対象外）**: `チー` / `ポン` / `カン` / `リーチ` / `アガリ` は手牌・河の展開次第のため実入力確認の対象外とし、配置・視認性のみ確認する。
4. **ボタンの過不足・視認性・分類確認**:
   - 必要ボタンが揃っており、重要表示と致命的に重なっていないこと。
   - **ボタン（`chi`, `pon`, `kan`, `extra0`, `reach`, `z`）が牌（特に `ny` 指定時の `tN`）や重要 HUD と致命的に重なっていないか確認し、被る場合は `games.json` の `pai_buttons` で空き領域へ調整すること**（汎用基準・退避パターンは [docs/ai_overlay_automation_and_improvements.md](../../../docs/ai_overlay_automation_and_improvements.md) 第5章を参照）。
   - 2画面モードの切替要否や特殊キー不足・プレイ不可要因が見つかった場合は、[templates/mahjong/game_meta.json](../../../templates/mahjong/game_meta.json) と個別詳細ページ（`docs/games/<rom>.md`・`docs/games/<rom>.en.md`）へ反映する。
5. **後片付け**: テスト終了後は `retroarch` を終了し、`overlays/mahjong/_tmp_pai_<rom>.cfg` と `/tmp/ra_verify.cfg` 等の一時ファイルを必ず削除すること。

---

## 2. テスト結果レポートの保存（ローカル専用・コミット禁止）

確認結果とスクリーンショットは、`.gitignore` 対象の **`reports/`** ディレクトリへ保存します（リポジトリにはコミットしません）：

- 報告書: `reports/verify_<rom>.md`
- 画像: `reports/images/<rom>_pai_live.png`, `reports/images/<rom>_pai_hitbox.png`
- **2画面構成のゲームの場合**: 設定で1人プレイヤー向けの1画面表示にできる場合は、**2画面表示（デフォルト状態）** のスクリーンショット（例: `reports/images/<rom>_dual.png`）と **1画面化表示**（`<rom>_pai_live.png` / `<rom>_pai_hitbox.png`）の**両方**を検証レポート内にインライン掲載すること（可能であれば1画面化前後の比較が分かるように載せる）。

---

## 3. Android AVD での実機相当テスト（必要時のみ）

スマホ／タブレットのアスペクト比での `landscape` / `portrait` 余白配置や実際のタッチタップ操作（`adb shell input tap`）を確認したい場合は、`config/avd.local.json` の設定で AVD を起動し、`adb push` で対象の `mahjong_<rom>.cfg` を `/sdcard/RetroArch/overlays/mahjong/` へ転送して確認します。
