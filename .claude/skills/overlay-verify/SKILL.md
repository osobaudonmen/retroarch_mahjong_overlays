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

---

## 1. WSL 版 RetroArch での実画面テスト（標準・高速）

### 一時設定ファイルの作成

対象 ROM 名 `<rom>` の `.cfg` を指定して `/tmp/ra_verify.cfg` を作成します：

```bash
mkdir -p /tmp/ra_screenshots /tmp/empty_xdg
cat <<EOF > /tmp/ra_verify.cfg
video_driver = "gl"
input_driver = "x"
video_scale = "2.0"
input_overlay_enable = "true"
input_overlay_pointer_enable = "true"
input_overlay_next = "f10"
input_audio_mute = "nul"
input_overlay = "$(pwd)/overlays/mahjong/mahjong_<rom>.cfg"
input_overlay_opacity = "0.700000"
input_overlay_auto_scale = "false"
input_overlay_show_inputs = "2"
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

> [!NOTE]
> - `input_overlay_auto_scale = "false"` は README の推奨設定（「オーバーレイの自動スケーリング」無効）を再現するための指定です。
> - `xdotool` でウィンドウを取得する場合は、起動直後の一時ウィンドウ（`BadWindow`）を避けるため `FAST_FORWARD` 等で起動が落ち着いてから `xdotool search --name "RetroArch" | tail -n 1` で取得してください。
> - `SCREENSHOT` 送信後は新規 PNG の生成を確認し、未生成の場合は待機時間を少しずつ延ばしながら（例: `0.5s` → `1.0s` → `1.5s`）最大3回リトライしてください。

### RetroArch の起動

- **FBNeo**:
  ```bash
  env -u WAYLAND_DISPLAY XDG_RUNTIME_DIR=/tmp/empty_xdg \
    retroarch -L ~/.config/retroarch/cores/fbneo_libretro.so \
    --appendconfig /tmp/ra_verify.cfg \
    <ROM_DIR>/fbneo/<rom>.7z
  ```
- **MAME**:
  ```bash
  env -u WAYLAND_DISPLAY XDG_RUNTIME_DIR=/tmp/empty_xdg \
    retroarch -L ~/.config/retroarch/cores/mame_libretro.so \
    --appendconfig /tmp/ra_verify.cfg \
    <ROM_DIR>/mame/<rom>.7z
  ```

### チェック項目

1. **起動〜ツモ牌（N牌）表示**: コイン投入（`5` または `Shift_R`）→ スタート（`1` または `Return`）後、親または自番で **N牌（14枚目）が表示されている状態** まで進める。
2. **牌位置の一致（`pai` レイヤー）**: N牌が表示された状態で `input_overlay_next`（例: `f10`、※`f9` はミュートと競合するため避ける）等で `pai` レイヤーへ切り替え、`tA.png`〜`tN.png` が14牌すべて（特に N牌含む）と一致していることを実画面スクショ＋座標重畳で確認する。
3. **キー入力の動作確認**:
   - **牌キー**: 左・中・右・ツモの代表として **`A`, `F`, `M`,（可能なら）`N`** を順に送信し、前後のスクリーンショットで実際に打牌されることを確認する。
   - **開始前・常時使える特殊キー**: `BET` や `F/F` 等、ゲーム開始前や通常ターンで確認できるキーは実入力で反応を確認する。
   - **展開依存キー（確認対象外）**: `チー` / `ポン` / `カン` / `リーチ` / `アガリ` は手牌・河の展開次第のため実入力確認の対象外とし、配置・視認性のみ確認する。
4. **ボタンの過不足・視認性**: 必要ボタンが揃っており、重要表示と致命的に重なっていないこと。

---

## 2. テスト結果レポートの保存（ローカル専用・コミット禁止）

確認結果とスクリーンショットは、`.gitignore` 対象の **`reports/`** ディレクトリへ保存します（リポジトリにはコミットしません）：

- 報告書: `reports/verify_<rom>.md`
- 画像: `reports/images/<rom>_pai_live.png`, `reports/images/<rom>_pai_hitbox.png`

---

## 3. Android AVD (`Pixel_9`) での実機相当テスト（必要時のみ）

スマホ／タブレットのアスペクト比での `landscape` / `portrait` 余白配置や実際のタッチ操作を確認したい場合は、`config/avd.local.json` の設定で AVD を起動し、`adb push` で対象の `mahjong_<rom>.cfg` を `/sdcard/RetroArch/overlays/mahjong/` へ転送して確認します。
