#!/bin/sh
set -eu
umask 077
target=.seats-bootstrap/organizer.json
mkdir -p .seats-bootstrap
chmod 700 .seats-bootstrap
if [ -e "$target" ]; then echo 'Credential file already exists; review rotation manually.' >&2; exit 1; fi
test -t 0 || { echo 'Run interactively in a terminal.' >&2; exit 1; }
tty_state=$(stty -g)
work=$(mktemp .seats-bootstrap/organizer.XXXXXX)
cleanup() { stty "$tty_state"; unset password confirmation; rm -f "$work"; }
trap cleanup EXIT
trap 'exit 130' INT TERM
printf 'Organizer username: '
IFS= read -r username
stty -echo
printf 'Password (16..72bytes, input hidden): '
IFS= read -r password
printf '\nConfirm password (hidden): '
IFS= read -r confirmation
stty "$tty_state"
printf '\n'
test "$password" = "$confirmation" || { echo 'Passwords differ.' >&2; exit 1; }
printf '%s\n%s\n' "$username" "$password" |
    docker run --rm -i --network none -v "$PWD/docker/create-organizer-credentials.php:/credential-helper.php:ro" php:8.4-cli php /credential-helper.php > "$work"
unset password confirmation
# Parent directory is0700; file must be readable by container www-data through the file bind mount.
chmod 644 "$work"
mv "$work" "$target"
echo 'Created protected credential file with password hash; no credentials printed.'
echo 'Set ORGANIZER_PROTECTION_ENABLED=true and ORGANIZER_CREDENTIALS_PATH=./.seats-bootstrap/organizer.json in local .env.'
