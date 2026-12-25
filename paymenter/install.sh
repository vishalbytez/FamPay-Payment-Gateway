#!/bin/sh
# Usage: sh paymenter/install.sh /path/to/paymenter
set -eu
[ $# -eq 1 ] && [ -f "$1/artisan" ] || { echo "Usage: sh paymenter/install.sh /path/to/paymenter" >&2; exit 1; }
here=$(cd "$(dirname "$0")" && pwd)
dest="$1/extensions/Gateways/UpiManual"
mkdir -p "$dest/lib"
cp -R "$here/UpiManual/." "$dest/"
cp "$here/../src/load.php" "$here/../src/EmailVerifier.php" "$here/../src/AlertParser.php" "$here/../src/ImapMailbox.php" "$dest/lib/"
# Files from older versions that are no longer used.
rm -f "$dest/EmailVerifier.php" "$dest/pay.blade.php" "$dest/build_pay.js" "$dest/logo.png" "$dest/resources/views/partials/logo.blade.php"
echo "Installed to $dest. Now run: php artisan optimize:clear"
