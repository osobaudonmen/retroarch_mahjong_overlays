# Taisen Hot Gimmick 3 Digital Surfing (`hotgmck3`)

This game originally runs on a **dual-screen arcade cabinet** (1P side and 2P side). Under MAME's default settings, both screens are displayed side-by-side. To use this repository's mahjong overlay (designed for single-screen 1P play), switch MAME's video layout to display only **Screen 0 (1P side)**.

## Single-Screen Setup Procedure (From Default Settings)

1. Launch the game with default settings (it will boot in dual-screen layout).
2. Press **`Tab`** to open the MAME menu (if you do not have a physical keyboard, see [the README instructions](../../README.en.md#how-to-display-dual-screen-games-in-single-screen-mode-on-mame) to temporarily use a keyboard overlay).
3. Navigate to **`Video Options`** → **`Screen #0`**.
4. Change the view mode from the default (`Dual Side-by-Side`, etc.) to **`Screen 0 Standard (4:3)`** (or **`Screen 0 Pixel Aspect (10:7)`**).
5. Press `Tab` to close the menu. The display switches to single-screen 1P view, matching the alignment of `mahjong_hotgmck3.cfg`.

> [!NOTE]
> Because the `pai` overlay layer scales with the game viewport's aspect ratio, tile and button hitboxes align accurately under both `4:3` and `10:7`. The changed setting is saved in MAME's configuration file (`cfg/hotgmck3.cfg`), so you do not need to repeat this step on future launches. Please play in 1P mode.
