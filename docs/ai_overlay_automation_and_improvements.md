# AIによるオーバーレイ自動生成・改善提案ドキュメント

本ドキュメントは、`overlays/mahjong/` の既存設計・慣習、ゲームリスト更新スクリプトの仕組み、および **AVD + adb + AI** を用いたオーバーレイ自動生成システムと改善案をまとめたものです。

---

## 1. 現行プロジェクトの慣習と構造

### 1.1 ファイル構成と生成フロー

1. **座標・オプション定義**: [`templates/mahjong/games.json`](../templates/mahjong/games.json)
   - 各ROM名をキーとし、以下のオブジェクトを保持します：
     ```json
     "rom_name": { "ax": ..., "ay": ..., "w": ..., "h": ..., "nx": ..., "buttons": ["bet"] }
     ```
     - `ax`: A牌の左辺X（正規化座標 `0.0〜1.0`）
     - `ay`: A牌の上辺Y（正規化座標 `0.0〜1.0`）
     - `w`: 1牌の幅（正規化座標）
     - `h`: 1牌の高さ（正規化座標、`0` 指定時は `1.0 - ay` で画面下端まで）
     - `nx`: N牌（ツモ牌）の左辺X（正規化座標、`0` 指定時は等間隔計算）
     - `extras`: `'bet'`（BETボタン）、`'ff'`（Flip Flopボタン）などのオプション文字列
2. **テンプレート**: [`templates/mahjong/mahjong.tmpl`](../templates/mahjong/mahjong.tmpl)
   - RetroArch用 `.cfg` テンプレート。5レイヤー構成：
     - `overlay0` (`landscape`): 横画面用（左右余白に A–N・機能ボタン配置、`full_screen = true`）
     - `overlay3` (`portrait`): 縦画面用（画面下部に A–N・機能ボタン配置、`full_screen = true`）
     - `overlay1` (`pai`): 牌上タップ用・半透明ラベルあり（`tA.png`〜`tN.png`、`full_screen = false`）
     - `overlay4` (`pai2`): 牌上タップ用・ラベルなし透明ボタン（`full_screen = false`）
     - `overlay2` (`hide`): 空レイヤー（画面中央 `0.5±0.5` の透明タップ領域で `landscape` へ復帰）
3. **生成スクリプト**: [`templates/mahjong/create.php`](../templates/mahjong/create.php)（`make mahjong` で実行）
   - `overlays/mahjong/mahjong_<rom>.cfg` を生成します。
4. **類似レイアウト検出**: [`templates/mahjong/check.php`](../templates/mahjong/check.php)
   - 完全連結クラスタリング（デフォルト閾値 `0.003`）で、座標がほぼ同一のゲーム群を抽出します。
5. **手動採寸ツール**: [`tools/measure_pai.html`](../tools/measure_pai.html)
   - `tools/screen.png` を読み込み、5本のルーラー（`A:LEFT`, `M:RIGHT`, `N:LEFT`, `TOP`, `BOTTOM`）をドラッグして `[nax, nay, nw, nh, nnx]` を算出します。
6. **配布ビルド**: [`.github/workflows/build-and-release.yml`](../.github/workflows/build-and-release.yml)
   - `main` へのpushで日本語版 (`_ja_`) と英語版 (`_en_`、`templates/mahjong/en/*.png` で置換) のZIPを自動リリースします。

---

## 2. MAME / FBNeo ゲームリスト更新の仕組みと必要ファイル

### 2.1 MAME (`tools/mame_mahjong_list.php`)

- **必要なもの**: **最新の MAME XML DAT ファイルのみ**（ソースコードは不要）。
  - プロジェクトルートの `mame.dat`（例: `mame0281.xml` へのシンボリックリンク）を `Menrui\Reader\MameDat::read($datFile, ['playable', 'original', 'mahjong'])` で読み込みます。
  - MAME の `-listxml` 出力（XML DAT）には `<input><control type="mahjong" buttons="...">` や `<driver status="good|imperfect">` が含まれるため、DAT単体で「動作可能・オリジナル・麻雀コントローラー（ボタン数19〜29）」を抽出できます。
- **更新先**: `mj_mame.md`（`<!-- mame_games -->` テーブル）。

### 2.2 FBNeo (`tools/fbneo_mahjong_list.php`)

- **必要なもの**: **最新の FBNeo DAT ファイル と FBNeo ソースコードの両方**。
  - `dats/FinalBurn Neo (ClrMame Pro XML, Arcade only).dat` には MAME のような `control type="mahjong"` 属性がないため、DATだけでは麻雀ゲームを判別できません。
  - そのためスクリプトは `src/burn/drv/<sourcefile>` を読み込み、`BurnInputInfo` 内に `'mah reach'` が含まれるドライバを解析し、`BurnDriver` 構造体の ROM名・入力定義と突合しています。
  - さらに、親ROMが `unplayable` でもクローンが動作する場合（例: `bnstars1` → `bnstars`、`jongpute` → `ttmahjng`）を救済するロジックが入っています。
- **補足**: `emulator-rom-manager` 等で RetroArch 用の最新 DAT を取得している場合、MAME はその DAT をそのまま利用可能ですが、FBNeo はソースコード（`libretro/FBNeo` リポジトリの `src/burn/drv/`）も併せて参照する必要があります。

---

## 3. 改善案・検討事項

### 3.1 異なるゲームで同じオーバーレイが使える場合にまとめるか？

`php templates/mahjong/check.php` を実行すると、同一基板・シリーズ（例: `hotgmck` 系5作、`lhdmg` 系5作、`makaijan`/`mjdiplob`/`daisyari`/`dondenmj`/`tontonb`/`majs101b`、`mjgnight`/`seljan2`/`jongtei` など）で座標が完全一致または誤差 `0.003` 以内のゲームが多数存在します。

- **すべて1つの共有 `.cfg` に統合する案のデメリット**:
  - RetroArch でゲームごとに「どの `.cfg` を選べばよいか」が分かりにくくなる（ユーザーがROM名で検索できない）。
- **推奨案（ハイブリッド方式）**:
  - **定義側（`games.json`）を共通化・エイリアス化する**:
    - レイアウトプリセット（例: `psikyo_hotgmck`, `dynax_mj_bet` 等）を定義し、同一レイアウトのゲームはそのプリセット名＋差分オプションだけを参照するようにします。これによりメンテナンス性が大幅に向上します。
  - **出力側（`overlays/mahjong/`）は引き続き `mahjong_<rom>.cfg` を生成する**（または RetroArch の Content Directory / Game Override 用の軽量参照にする）:
    - 1ファイル約10KB・113本で約1.2MBと軽量なため、配布物はROM名と1対1対応のままにしておく方がユーザー体験として最も迷いません。

### 3.2 オーバーレイに未実装のボタンの追加

現在 `README.md` のキーバインド表には以下のキーが記載されていますが、`create.php` / `mahjong.tmpl` で対応できているのは一部のみです：

| ボタン | キー | 現状の対応状況 |
|---|---|---|
| A〜N | `A`〜`N` | ✅ 全ゲーム対応 |
| チー / ポン / カン / リーチ / ロン | `Space` / `LAlt` / `LCtrl` / `LShift` / `Z` | ✅ 全ゲーム対応 |
| BET | `3` (MAME) / `2` (FBNeo) | ⚠️ `create.php` で1枠のみ対応 |
| Flip Flop (F/F) | `Y` | ⚠️ `create.php` で1枠のみ対応 |
| **Last Chance** | `Right Alt` | ❌ 未実装 |
| **Take Score** | `Right Ctrl` | ❌ 未実装 |
| **Double Up** | `Right Shift` | ❌ 未実装 |
| **Big / Small** | `Enter` / `Backspace` | ❌ 未実装 |
| **MAME Menu (Tab)** | `Tab` | ❌ 未実装（1画面設定やDIP設定時にキーボード切替が必要） |
| **Service / Test** | `F2` / `9` など | ❌ 未実装 |

- **現状の制約**: `create.php` の `for ($i = 0; $i < 1; $i++)` により、`%EXTRA0:` しか展開されず、**`bet` と `ff` を両方持つゲームすら同時に出せません**。
- **改善案**:
  1. `create.php` を固定テンプレート置換（`%EXTRA0:` のみ）から、ボタンリスト配列をもとに `overlayX_descs` と `descN` を動的に組み立てる方式へ刷新する。
  2. 2個目以降の追加ボタン（`Double Up`, `Take Score`, `Big`, `Small`, `Last Chance` など脱衣・メダル麻雀のボーナスゲーム用ボタン）は、左右余白の空きスロット、または **「ボーナス/拡張ボタン用サブレイヤー（例: `bonus`）」** に切り替えて使えるようにする。
  3. MAMEとFBNeoでキーが異なる `BET`（MAME=`3`, FBNeo=`2`）については、必要に応じて設定や別ボタンでフォローできるようにする。

### 3.3 ボタン・オーバーレイ切り替えなどのUI改善点

1. **レイヤー遷移の導線改善**:
   - 現行: `landscape` →(`layers`)→ `pai` →(`layers`)→ `pai2` →(`layers`)→ `hide` →(画面タップ)→ `landscape`
   - `pai` や `pai2` から直接 `landscape` に戻る導線がなく、必ず `hide` を経由する必要があります。画面上部のアイコン配置や `next_target` の整理（例: 長押しや専用戻るボタン、または `pai`⇄`pai2`⇄`landscape` の整理）を検討できます。
2. **`full_screen` 設定の統一検証**:
   - `landscape` / `portrait` / `hide` は `full_screen = true`、`pai` / `pai2` は `full_screen = false` となっています。端末のアスペクト比によっては `full_screen = false` と「オーバーレイの自動スケーリング無効」の組み合わせで挙動差が出るため、実機/AVDでの検証基準を統一します。
3. **上部システムボタンとゲーム画面の干渉軽減**:
   - `y=0.04` に `settings`, `pause`, `forward`, `layers`, `coin`, `play` が横並びに配置されており、上家の手牌や点数表示に重なるゲームがあります。システムバーを折りたたむトグルや、横画面時は左右余白の上端に逃がすレイアウトが有効です。

---

## 4. AVD + adb + AI によるオーバーレイ自動生成設計

### 4.1 全体アーキテクチャ

Windows ホスト上の Android Studio AVD と `adb` を用い、WSL2 / AI エージェントから以下を自動実行します：

1. **AVD 起動制御（表示 / ヘッドレス切り替え対応）**:
   - 麻雀ゲームは横長（4:3）が基本のため、**タブレットまたはスマホを横向き（Landscape）** で運用します。
   - **表示モード（通常）**: `emulator.exe -avd <AVD_NAME>`（動作の様子を目視確認可能）
   - **ヘッドレスモード**: `emulator.exe -avd <AVD_NAME> -no-window -no-audio -gpu swiftshader_indirect`
   - 環境変数または設定ファイル（例: `AVD_HEADLESS=0|1`）やコマンド引数で切り替えられるようにします。
2. **RetroArch + ROM 投入とゲーム起動**:
   - `adb push` で対象ROM・オーバーレイを端末へ転送。
   - `adb shell am start` で RetroArch（MAME または FBNeo コア + ROMパス）を起動。
3. **adb による自動操作とスクリーンショット取得**:
   - タイトル画面・デモ画面をスキップするため、`adb shell input keyevent`（コイン投入 `KEYCODE_5` / `SELECT`、スタート `KEYCODE_1` / `START`）を一定間隔で送信。
   - 対局開始後（配牌が表示された状態）で `adb exec-out screencap -p > screen.png` を取得。
4. **AI / 画像解析による自動採寸**:
   - 取得したスクリーンショット（横長画面内のゲーム映像領域と手牌13枚＋ツモ牌1枚＝計14牌）を解析し、
     - A牌の左端X (`ax`)、上端Y (`ay`)
     - 1牌の幅 (`w`)、高さ (`h`)
     - N牌（ツモ牌）の左端X (`nx`)
     を正規化座標 `0.0〜1.0` で算出します。
   - 画面上のボタン表示（「BET」「F/F」「W-UP」等）や MAME XML / FBNeo ソースの入力定義から必要な追加ボタン（`'bet'`, `'ff'` 等）を判定します。
5. **生成と視覚検証**:
   - `templates/mahjong/games.json` へ追記し、`make mahjong` で `mahjong_<rom>.cfg` を生成。
   - 生成した座標をスクリーンショット上に重畳描画（または `tools/overlay_generator.html` で確認）し、ズレがないか検証します。
   - 必要に応じて `make readme` で `mj_mame.md` / `mj_fbneo.md` の `✅` を更新します。

### 4.2 今後の実装ステップ

1. **フェーズ1（UI・手動/半自動の統合）**: `tools/overlay_generator.html` で採寸＋プレビュー＋`games.json` 出力＋AVDコマンド生成を統合。
2. **フェーズ2（adb パイプラインスクリプト）**: Windows `emulator.exe` / `adb.exe` を WSL2 から呼び出すラッパー（ヘッドレス/GUI切替、横向き固定、RetroArch起動、スクリーンショット取得）を実装。
3. **フェーズ3（AI自動採寸・検証ループ）**: スクリーンショットから14牌のバウンディングボックスを自動検出し、`games.json` 更新→`make mahjong`→AVD上でオーバーレイ適用確認までを自動化。

---

## 5. オーバーレイ座標・ボタン調整のノウハウ（汎用ガイド）

新規ゲームの採寸や実画面検証で発生するレイアウト調整を、個別タイトルに依存せず汎用的に適用するための基準をまとめます。

### 5.1 機能ボタン（`pai_buttons`）の配置調整と重なり回避

`templates/mahjong/mahjong.tmpl` の `pai` レイヤー（`overlay1`）および `pai2` レイヤー（`overlay4`）では、機能ボタンのデフォルト座標が以下のように配置されています（各ボタンのヒットボックス半幅・半高は `0.05, 0.04`、つまり幅 `0.10` × 高さ `0.08` の範囲を占有します）：

- 左列: `chi` (`0.06, 0.40`) / `pon` (`0.06, 0.50`) / `kan` (`0.06, 0.60`)
- 右列: `extra0` (`0.94, 0.40`, `BET` / `F/F` 用) / `reach` (`0.94, 0.50`) / `z` (`0.94, 0.60`, アガリ)

`games.json` の `pai_buttons` では、これら **6キーすべて（`chi`, `pon`, `kan`, `extra0`, `reach`, `z`）を `[x, y]` 形式で個別に上書き可能** です。ゲーム画面上の牌・UIとボタンが干渉する場合は、以下の汎用パターンで退避します：

1. **上段 N 牌（`ny` 指定）や右側の表示と重なる場合**:
   - `extra0` が未使用なら、空いている上段スロットへ順に詰める（例: `reach: [0.94, 0.4]`, `z: [0.94, 0.5]`）。
   - `extra0` も使用中の場合は、`y = 0.25〜0.30` 付近の上部空き領域へ退避する、あるいは重ならない `x` 座標（例: `0.85` や `0.94`）へ調整する。
2. **左側 UI（点数・キャラ・ポン/チー表示等）と重なる場合**:
   - 同様に `chi`, `pon`, `kan` の `y` 座標を上下にずらす（例: `[0.06, 0.30]` へ詰める、または `[0.06, 0.70]` へ下げる）。
3. **判定基準**:
   - ボタン中心 `(bx, by)` に対して `[bx - 0.05, bx + 0.05] × [by - 0.04, by + 0.04]` の領域が、N 牌や手牌・重要 HUD（ドラ・残り牌数・選択プロンプト等）と重ならないこと。

### 5.2 任意アスペクト比のゲーム描画領域（ビューポート）と正規化座標の算出

`overlay1`（`pai` レイヤー）は `overlay1_full_screen = false` のため、正規化座標 `0.0〜1.0` はウィンドウ全体 `(W, H)` ではなく **ゲーム描画領域 `(vx, vy, vw, vh)`** にマッピングされます。

- **ビューポートの求め方（汎用式）**:
  - ウィンドウ解像度 `(W, H)`（標準検証時は `854x534`）と、ゲームの表示アスペクト比 `DAR`（例: 標準横画面 `4/3`、縦2画面スタック `2/3` など）から算出するか、実画面の非黒領域バウンディングボックスを実測する：
    - `vh = H`、`vw = round(vh * DAR)`、`vx = round((W - vw) / 2)`、`vy = 0`
    - 例: `854x534` で `4:3` の場合は `vx = 71, vw = 712`、`2:3`（縦2画面）の場合は `vx = 249, vw = 356`。
- **ピクセル実測値から `games.json` への変換式**:
  - `ax = (A左端X - vx) / vw`
  - `ay = (手牌上端Y - vy) / vh`
  - `w  = (M右端X - A左端X) / (13 * vw)`
  - `h  = (手牌下端Y - 手牌上端Y) / vh`
  - `nx = (N左端X - vx) / vw`
  - `ny = (N上端Y - vy) / vh`（N牌が手牌 `A`〜`M` と別段にある場合のみ指定。`create.php` 内部で `ny + h` が中心 Y に変換されるため、`ay` と同じく**牌の上辺 Y** を指定する）

※ ヒットボックス重畳図（`*_pai_hitbox.png`）を描画する際も、必ず上記と同じ `(vx, vy, vw, vh)` を基準に変換すること。

### 5.3 マルチディスプレイ・サブ液晶（LCD）搭載筐体の採寸基準

テーブル筐体などでメイン画面（`screen`）と手元確認用のサブ LCD（`lcd0` / `lcd1`）が同時に描画されるゲームでは、**「プレイヤーが牌の絵柄を実際に視認して操作する領域」かつ「タップ面積が大きい領域」**を採寸対象に選びます：

- メイン画面側の自牌が裏向き（伏せ牌）になっていたり極端に小さい場合、メイン画面上にオーバーレイを置いても視認と操作が一致しません。
- 1P 側（下部）のサブ LCD に表向きの手牌が表示される場合は、手元 LCD 側の牌座標を採寸・配置する方が自然な操作感になり、メイン画面の視認性も妨げません。
