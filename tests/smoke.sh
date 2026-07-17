#!/usr/bin/env bash

set -euo pipefail

host="127.0.0.1"
port="${PORT:-18080}"
base_url="http://${host}:${port}"
api_key="smoke-test-key"
log_file="$(mktemp)"

API_KEY="$api_key" CORS_ALLOW_ORIGIN="http://localhost:3000" \
  php -S "${host}:${port}" -t . >"$log_file" 2>&1 &
server_pid=$!

cleanup() {
  kill "$server_pid" 2>/dev/null || true
  wait "$server_pid" 2>/dev/null || true
  rm -f "$log_file"
}
trap cleanup EXIT

for _ in $(seq 1 30); do
  if curl --silent --fail --header "X-API-Key: $api_key" "$base_url/v1/status" >/dev/null; then
    break
  fi
  sleep 0.1
done

assert_status() {
  local expected="$1"
  shift
  local actual
  actual="$(curl --silent --output /dev/null --write-out '%{http_code}' "$@")"
  if [[ "$actual" != "$expected" ]]; then
    echo "Expected HTTP $expected, received $actual: curl $*" >&2
    echo "Server log:" >&2
    sed -n '1,120p' "$log_file" >&2
    exit 1
  fi
}

assert_status 200 --header "X-API-Key: $api_key" "$base_url/v1/status"
assert_status 200 --header "X-API-Key: $api_key" --header 'Content-Type: application/json' \
  --data '{"action":"smoke-test"}' "$base_url/v1/status"
assert_status 401 "$base_url/v1/status"
assert_status 404 --header "X-API-Key: $api_key" "$base_url/v1/missing"
assert_status 400 --header "X-API-Key: $api_key" --header 'Content-Type: application/json' \
  --data '{invalid' "$base_url/v1/status"
assert_status 204 --request OPTIONS "$base_url/v1/status"

response="$(curl --silent --header "X-API-Key: $api_key" "$base_url/v1/status")"
grep -q '"request_id": "req_' <<<"$response"

echo "REST API smoke tests passed"
