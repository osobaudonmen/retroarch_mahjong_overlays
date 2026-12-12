# Mahjong Kyo Retsuden (`mahretsu`)

This is a NeoGeo (MVS) mahjong game that supports **standard gamepad (joystick + buttons) controls** in addition to a mahjong control panel. Therefore, a dedicated mahjong overlay is **not required / excluded (`➖`)**.

## How to Enable Gamepad Controls (From Default Settings)

Unlike `bakatono` and `minasan`, **`mahretsu` supports gamepad (joystick) controls out of the box with default settings** in both MAME and FinalBurn Neo.

### FinalBurn Neo (`fbneo_libretro.so`)

**Gamepad controls work out of the box with default settings** (no configuration changes needed).

- If gamepad controls do not work, open the RetroArch Quick Menu (`F1`) → `Core Options` and verify that **`Mahjong control panel`** is set to **`Off`** (default).

### MAME (`mame_libretro.so`)

**Gamepad controls work out of the box with default settings** (`Controller` = `Joystick`).

- If you previously changed the setting, press **`Tab`** → **`DIP Switches`** → set **`Controller`** back to **`Joystick`** (default), then select **`Reset System`** (or press **`F3`**).
