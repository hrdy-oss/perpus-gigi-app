#!/bin/bash
# Perbarui kredensial AWS lab (berubah tiap sesi lab) di server. Jalankan dengan sudo.
# Pemakaian: sudo ./update-credentials.sh ACCESS_KEY SECRET [SESSION_TOKEN]
set -e
F=/etc/perpustakaan.env
[ $# -ge 2 ] || { echo "Pemakaian: $0 ACCESS_KEY SECRET [SESSION_TOKEN]"; exit 1; }
sed -i '/^AWS_ACCESS_KEY_ID=/d;/^AWS_SECRET_ACCESS_KEY=/d;/^AWS_SESSION_TOKEN=/d' "$F"
printf 'AWS_ACCESS_KEY_ID=%s\nAWS_SECRET_ACCESS_KEY=%s\nAWS_SESSION_TOKEN=%s\n' "$1" "$2" "${3:-}" >> "$F"
echo "Selesai. File env dibaca ulang pada setiap request, tidak perlu restart Apache."
