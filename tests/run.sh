#!/bin/sh
# Run every check: sh plugins/mercator/uploader/tests/run.sh
dir=$(dirname "$0"); status=0
for f in "$dir"/*.php; do
    [ "$(basename "$f")" = bootstrap.php ] && continue
    out=$(php "$f"); echo "$(basename "$f"): $out"
    echo "$out" | grep -q ' 0 failed$' || status=1
done
exit $status
