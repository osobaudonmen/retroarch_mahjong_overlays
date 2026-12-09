# スキルを使用したオーバーレイ運用ガイド

このドキュメントでは、リポジトリ内の2つのスキル（`overlay-generator` / `overlay-verify`）を使って、新規麻雀ゲームのオーバーレイ作成から動作確認・公開までを効率よく回す運用手順をまとめます。

---

## 1. 2つのスキルの役割分担

| スキル | パス | 役割 |
|---|---|---|
| `overlay-generator` | [SKILL.md](../.agents/skills/overlay-generator/SKILL.md) | 未対応 ROM の起動・配牌画面撮影・牌座標採寸・`games.json` 追記・`.cfg` 生成、手動採寸 UI（[overlay_generator.html](../tools/overlay_generator.html)）の起動 |
| `overlay-verify` | [SKILL.md](../.agents/skills/overlay-verify/SKILL.md) | 生成済み `.cfg` の実画面検証（`pai` レイヤー一致・代表牌 `A/F/M/N` 打牌・`BET`/`F/F` 確認）と `reports/` へのテストレポート出力 |

設計背景や自動化の仕組みの詳細は [ai_overlay_automation_and_improvements.md](./ai_overlay_automation_and_improvements.md) を参照してください。

---

## 2. 基本の運用フロー（WSL2 RetroArch 標準）

普段の作成・検証は、起動が速い **WSL2 版 RetroArch（X11 強制 + `input_driver = "sdl2"`）** を使って進めます。

```text
[Step 1] 対象ROMの採寸・生成 (overlay-generator)
  ├─ ユーザー操作: AI に作成（または Step 2 まで一括）を依頼する
  │   ├─ 例) 「<rom> のオーバーレイを作って」
  │   └─ 例) 「まだ未対応の MAME 麻雀ゲームを1つ選んで作成・検証して」
  └─ AI の動作: RetroArch起動 → 配牌撮影 → 座標採寸 → games.json追記 + make mahjong

[Step 2] 実画面テストと目視確認 (overlay-verify)
  ├─ ユーザー操作（単独で検証を依頼する場合）:
  │   └─ 例) 「<rom> のオーバーレイを検証して、テストレポートを作成して」
  ├─ AI の動作: paiレイヤー表示・代表牌(A/F/M/N)打牌テスト → reports/ 出力
  └─ ユーザー確認（目視）:
      ├─ reports/images/<rom>_pai_hitbox.png で 14牌の枠ズレ・重なりがないか確認
      └─ reports/verify_<rom>.md で打牌結果・必要ボタン (BET / F/F) の過不足を確認

[Step 3] 問題があれば微調整（問題なければスキップ）
  ├─ ユーザー操作（AIに修正を頼む場合）:
  │   ├─ 例) 「N牌が右に少しズレているので調整して再検証して」
  │   └─ 例) 「<機能ボタン> が手牌と被るので pai_buttons で上に逃がして再検証して」
  ├─ ユーザー操作（UIで手動調整する場合）:
  │   ├─ 1. 例) 「オーバーレイ生成を開いて」→ ブラウザで overlay_generator.html を開く
  │   └─ 2. スライダーで調整後、出力 JSON を貼り付けて 例) 「この値で再生成・検証して」
  └─ AI の動作: games.json 更新 → make mahjong → overlay-verify で再検証

[Step 4] 対応表更新 & コミット・Push
  ├─ ユーザー操作: 一覧更新とコミット（公開時に push）を指示する
  │   ├─ 例) 「make readme_mame を実行して、今回の変更をコミットして」
  │   └─ 例) 「問題ないので git push して」
  └─ AI の動作: mj_mame.md / mj_fbneo.md 更新 → git commit / push（CIで配布物自動ビルド）
```

### Step 1: 対象 ROM の採寸とオーバーレイ生成
- **ユーザーがやること（プロンプト例）**:
  - ROM 指定: `「citylove のオーバーレイを作って、テストレポートまで作成して」`
  - お任せ: `「まだオーバーレイがない MAME 麻雀ゲームを1つ選んで作成・検証して」`
  - ※Step 1 と Step 2 はまとめて依頼すると 1回のやり取りで完了します（「検証して」には `reports/` へのテストレポート・画像出力も含まれます）。
- **AI が実行すること（`overlay-generator`）**:
  1. 一時設定（`/tmp/ra_measure.cfg`、`config_save_on_exit = "false"`）で対象 ROM を起動
  2. `xdotool` でコイン投入（`5`）・スタート（`1`）を送り、配牌14枚表示まで進行
  3. `import` で `854x534` の画面を撮影し、4:3 描画領域基準で `ax`, `ay`, `w`, `h`, `nx` を計測
  4. `buttons`（`bet` / `ff` 等）の要否を判定して [games.json](../templates/mahjong/games.json) に追記し、`make mahjong` で `overlays/mahjong/mahjong_<rom>.cfg` を生成

### Step 2: 実画面・入力検証とレポート確認
- **AI が実行すること（`overlay-verify`）**:
  1. `overlay0_` と `overlay1_` をスワップした一時オーバーレイで `pai` レイヤーを直接表示
  2. 代表牌（`a`, `f`, `m`, `n`）および常時使える特殊キー（`BET`=`3`、`F/F`=`y` 等）を送信し、前後スクリーンショットで実際に打牌・反応することを確認
- **ユーザーがやること（目視確認）**:
  - 以下のローカルレポート（`.gitignore` 対象）を開いて問題ないか確認します：
    - 報告書: `reports/verify_<rom>.md`（打牌や `BET`/`F/F` の合否）
    - 実画面: `reports/images/<rom>_pai_live.png`（`pai` レイヤーの見え方）
    - ヒットボックス重畳図: `reports/images/<rom>_pai_hitbox.png`（14牌 `A`〜`N` の枠ズレやボタン干渉の有無）

### Step 3: 微調整と例外対応（`pai_buttons`）
- **ユーザーがやること（問題が見つかった場合のみ）**:
  - **座標の微調整を AI に任せる場合**: `「A〜M の幅が少し狭いので広げ直して再検証して」` のように指示
  - **UI で自分で数値を決めたい場合**: `「オーバーレイ生成を開いて」` と指示して [overlay_generator.html](../tools/overlay_generator.html) で調整し、生成された JSON を貼り付けて `「この値で反映して再検証して」` と依頼
  - **ボタン退避を依頼する場合**: `「pai レイヤーの機能が手牌と重なるので pai_buttons で逃がして」` と指示
- **レイアウト方針**:
  - **基本はデフォルト位置（`y = 0.40, 0.50, 0.60`）を維持**します。全タイトルで指の位置が統一されるうえ、背景の文字が少し透けて見える程度であれば `layers` 切替でも回避できます。
  - 固定位置が **手牌（`A`〜`N`）や操作必須 UI と物理的に重なって誤爆する場合のみ**、[games.json](../templates/mahjong/games.json) に `pai_buttons` を追加して退避します。

### Step 4: 対応ゲーム一覧の更新とコミット
- **ユーザーがやること（プロンプト例）**:
  - `「make readme_mame を実行して、追加したオーバーレイをコミットして」`（FBNeo の場合は `make readme_fbneo`）
  - 公開したいタイミングで `「git push して」`
- **実行されるコマンド**:
  ```bash
  make readme_mame    # MAME (mame.dat) から mj_mame.md を更新
  make readme_fbneo   # FBNeo DAT / ソースから mj_fbneo.md を更新
  ```
  `main` へ `git push` すると、GitHub Actions（[.github/workflows/build-and-release.yml](../.github/workflows/build-and-release.yml)）が日本語版・英語版のリリースアーカイブを自動ビルドします。

---

## 3. 手動で座標を微調整したい場合（UI の起動）

自動採寸の数値を目視で微調整したい場合は、AI に次のように指示します：

> 「オーバーレイ生成を開いて」

`overlay-generator` スキルがローカル HTTP サーバーを起動し、[tools/overlay_generator.html](../tools/overlay_generator.html) をブラウザで開ける状態にします。画面にスクリーンショットを読み込ませ、14牌プレビューを見ながら `games.json` 用の JSON をそのまま出力できます。

---

## 4. Android AVD を使うケース（必要時のみ）

WSL2 環境では `xdotool` のマウスクリックが XWayland 上で届かないため、**タッチタップそのものやスマホ／タブレット比率での余白（`landscape` / `portrait`）を確認したい場合のみ** Android AVD を使用します。

- 接続設定は `config/avd.local.json`（`.gitignore` 対象）に記載し、形式は [config/avd.example.json](../config/avd.example.json) を参照してください。
- 検証時は `adb push` で対象 `.cfg` を AVD へ転送し、`adb shell input tap` と `adb exec-out screencap -p` で実タップを確認します。

---

## 5. よく使う指示プロンプト例

| やりたいこと | 指示の例 |
|---|---|
| 新規ゲームを1本作成〜検証 | 「`citylove` のオーバーレイを作って、テストレポートまで作成して」 |
| 未対応リストから進める | 「まだオーバーレイがない MAME 麻雀ゲームを1つ選んで作成・検証して」 |
| 既存オーバーレイの検証 | 「`mahjong_hotgmck.cfg` を `overlay-verify` で検証してレポートを出して」 |
| 手動調整 UI を開く | 「オーバーレイ生成を開いて」 |
| 機能ボタンの例外退避 | 「`pai` レイヤーのボタンが牌と被るので、`pai_buttons` で調整して再検証して」 |
| 仕上げのリスト同期 | 「`make readme_mame` を実行して、`games.json` と `.cfg` と合わせてコミットして」 |

---

## 6. 運用上のルール・注意事項

- **ROM ディレクトリは読み取り専用**: `rom_dir_host` 等の中身は変更・削除しません。
- **個人設定を汚さない**: `~/.config/retroarch/retroarch.cfg` は直接編集せず、テスト時は `/tmp/` の一時設定を `--appendconfig`（`config_save_on_exit = "false"`）で渡します。
- **`.cfg` は直接手編集しない**: 変更は必ず [games.json](../templates/mahjong/games.json) または [mahjong.tmpl](../templates/mahjong/mahjong.tmpl) に行い、`make mahjong` で再生成します。
- **環境依存・一時ファイルをコミットしない**: `config/avd.local.json` や `reports/`、一時オーバーレイ（`_tmp_pai_*.cfg`）はリポジトリに含めません。
