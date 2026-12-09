all: mahjong

mahjong:
	cd overlays/mahjong/ && php ../../templates/mahjong/create.php

install:
	composer install

install_develop:
	COMPOSER=composer.develop.json composer install

update:
	composer update

update_develop:
	COMPOSER=composer.develop.json composer update

readme: readme_fbneo readme_mame

readme_fbneo:
	php tools/fbneo_mahjong_list.php fbneo mj_fbneo.md ja
	php tools/fbneo_mahjong_list.php fbneo mj_fbneo.en.md en

readme_mame:
	php tools/mame_mahjong_list.php mame.dat mj_mame.md ja
	php tools/mame_mahjong_list.php mame.dat mj_mame.en.md en
