# Tokimeki Mahjong Paradise - Dear My Love (`tmmjprd`)

This game originally runs on a **dual-screen arcade cabinet** (1P side and 2P side). Under MAME's default settings, both screens are displayed side-by-side. To use this repository's mahjong overlay (designed for single-screen 1P play), switch MAME's video layout to display only **Screen 0 (1P side)**.

## Single-Screen Setup Procedure (From Default Settings)

1. Launch the game with default settings (it will boot in dual-screen layout).
2. Press **`Tab`** to open the MAME menu.
3. Navigate to **`Video Options`** → **`Screen #0`**.
4. Change the view mode from the default (`Dual Side-by-Side`, etc.) to **`Screen 0 Standard (4:3)`**.
5. Press `Tab` to close the menu. The display switches to single-screen 4:3 (1P side), matching the alignment of `mahjong_tmmjprd.cfg`.

> [!NOTE]
> The changed setting is saved in MAME's configuration file (`cfg/tmmjprd.cfg`), so you do not need to repeat this step on future launches. Please play in 1P mode.
