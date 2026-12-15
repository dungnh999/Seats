#!/bin/sh
set -eu
umask 077
work=$(mktemp -d)
tty_state=''
cleanup() {
    if [ -n "$tty_state" ]; then stty "$tty_state"; fi
    rm -f "$work/private.headers" "$work/error.headers" "$work/scan-input"
    rmdir "$work"
}
trap cleanup EXIT
trap 'exit 130' INT TERM
command -v curl >/dev/null
docker compose ps -a
printf 'Paste a current private management URL (input hidden): '
if [ -t 0 ]; then tty_state=$(stty -g); stty -echo; fi
IFS= read -r manage_url
if [ -n "$tty_state" ]; then stty "$tty_state"; tty_state=''; fi
printf '\n'
case "$manage_url" in
    http://localhost:8080/registrations/*|http://127.0.0.1:8080/registrations/*) ;;
    *) echo 'Only a local Seats management URL is accepted.' >&2; exit 1 ;;
esac
token=${manage_url##*/}
printf '%s' "$token" | grep -Eq '^[a-f0-9]{64}$' || { echo 'Invalid management URL format.' >&2; exit 1; }
code=$(curl --silent --show-error --max-time 10 -D "$work/private.headers" -o /dev/null -w '%{http_code}' "$manage_url")
test "$code" = 200 || { echo "FAIL: private page status $code" >&2; exit 1; }
grep -Eiq '^Cache-Control:.*no-store' "$work/private.headers"
grep -Eiq '^Referrer-Policy:[[:space:]]*no-referrer[[:space:]]*$' "$work/private.headers"
echo 'PASS: private HTTP 200, Cache-Control no-store, Referrer-Policy no-referrer.'
code=$(curl --silent --show-error --max-time 10 -D "$work/error.headers" -o /dev/null -w '%{http_code}' http://localhost:8080/registrations/invalid-checkpoint-b-final)
test "$code" = 404 || { echo "FAIL: invalid token status $code" >&2; exit 1; }
grep -Eiq '^Cache-Control:.*no-store' "$work/error.headers"
grep -Eiq '^Referrer-Policy:[[:space:]]*no-referrer[[:space:]]*$' "$work/error.headers"
echo 'PASS: invalid-token HTTP 404 with private error headers.'
code=$(curl --silent --show-error --max-time 10 -X POST -o /dev/null -w '%{http_code}' http://localhost:8080/events)
test "$code" = 419 || { echo "FAIL: missing-CSRF status $code" >&2; exit 1; }
echo 'PASS: current image rejects real HTTP POST without CSRF (419).'
printf '%s\n' "$token" > "$work/scan-input"
docker compose logs --no-color app >> "$work/scan-input" 2>&1
# Copy only this diagnostic helper; no rebuild or backend changes are needed.
docker compose cp docker/log-privacy-scan.php app:/tmp/seats-log-privacy-scan.php
docker compose exec -T app php /tmp/seats-log-privacy-scan.php < "$work/scan-input"
unset token manage_url
echo 'Final security checks completed. Share only these PASS/FAIL lines, never the private URL.'
