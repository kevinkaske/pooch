#!/usr/bin/env bash
# Pooch installer
#
# Creates a new Pooch application in a new folder.
#
#   curl -fsSL https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/install.sh | bash
#
# Pass the folder name to skip the question:
#
#   curl -fsSL https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/install.sh | bash -s -- pound

# Everything runs inside main(), so nothing happens if the download is cut off partway through.
main() {
	set -euo pipefail

	local composer_json_url="https://raw.githubusercontent.com/kevinkaske/pooch/master/setup/base/composer.json"
	local app_name="${1:-}"

	# Check that the required tools are installed.
	local missing=0
	local tool
	for tool in php composer curl; do
		if ! command -v "$tool" >/dev/null 2>&1; then
			echo "Error: $tool is not installed." >&2
			missing=1
		fi
	done
	if [ "$missing" -ne 0 ]; then
		echo "Pooch needs PHP 8.1 or newer, Composer (https://getcomposer.org) and curl." >&2
		exit 1
	fi

	if ! php -r 'exit(version_compare(PHP_VERSION, "8.1.0", ">=") ? 0 : 1);'; then
		echo "Error: Pooch needs PHP 8.1 or newer. You have PHP $(php -r 'echo PHP_VERSION;')." >&2
		exit 1
	fi

	# Ask for the folder name. When this script is piped into bash, stdin is the script
	# itself, so the question is read from the terminal instead.
	if [ -z "$app_name" ]; then
		if ! { exec 3</dev/tty; } 2>/dev/null; then
			echo "Error: no terminal to ask for a folder name. Pass one instead: bash -s -- my-app" >&2
			exit 1
		fi
		printf "What should the new application's folder be called? "
		read -r app_name <&3
		exec 3<&-
	fi

	if [ -z "$app_name" ]; then
		echo "Error: no folder name given." >&2
		exit 1
	fi
	if ! [[ "$app_name" =~ ^[A-Za-z0-9][A-Za-z0-9._-]*$ ]]; then
		echo "Error: use only letters, numbers, dots, dashes and underscores in the folder name." >&2
		exit 1
	fi
	if [ -e "$app_name" ]; then
		echo "Error: $app_name already exists here. Choose another name." >&2
		exit 1
	fi

	echo "Creating $app_name..."
	mkdir "$app_name"
	cd "$app_name"

	curl -fsSL -o composer.json "$composer_json_url"
	composer install
	php vendor/kevinkaske/pooch/setup/new_application.php

	echo
	echo "Your Pooch application is ready. To start it:"
	echo
	echo "  cd $app_name"
	echo "  php -S localhost:8000 router.php"
	echo
	echo "Then open http://localhost:8000"
}

main "$@"
