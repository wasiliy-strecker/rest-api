# Framework-free PHP REST API

[![API checks](https://github.com/wasiliy-strecker/rest-api/actions/workflows/php.yml/badge.svg)](https://github.com/wasiliy-strecker/rest-api/actions/workflows/php.yml)
[![License: MIT](https://img.shields.io/badge/License-MIT-yellow.svg)](LICENSE)

A deliberately small REST API that demonstrates HTTP fundamentals without a framework: versioned routing, JSON and form payloads, API-key authentication, CORS preflight handling, consistent errors, and request correlation IDs.

This repository is a focused backend lab rather than a production service. Keeping the implementation in one entry point makes the protocol behavior easy to inspect.

## Request lifecycle

```text
request
  -> CORS headers / OPTIONS short-circuit
  -> API key authentication
  -> version and endpoint routing
  -> method and payload validation
  -> JSON response + request_id
```

## Run locally

Requirements: PHP 8.1 or newer and `curl` for the smoke tests.

```bash
API_KEY=local-development-key \
CORS_ALLOW_ORIGIN=http://localhost:3000 \
php -S 127.0.0.1:8080
```

Then call the status endpoint:

```bash
curl -i \
  -H 'X-API-Key: local-development-key' \
  http://127.0.0.1:8080/v1/status
```

Expected response:

```json
{
  "api_version": "v1",
  "status_code": 200,
  "request_id": "req_...",
  "message": "API is online",
  "received_method": "GET"
}
```

`test.http` contains ready-to-run examples for IDE HTTP clients.

## API contract

### `GET /v1/status`

Returns service status. Requires `X-API-Key`.

### `POST /v1/status`

Accepts an `application/json` or `application/x-www-form-urlencoded` payload and echoes it under `payload`. Requires `X-API-Key`.

### Error responses

| Status | Meaning |
| --- | --- |
| `400` | Invalid API version, malformed JSON, or unsupported JSON shape |
| `401` | Missing or invalid API key |
| `404` | Unknown v1 endpoint |
| `405` | Method not supported by the endpoint |
| `500` | Server started without `API_KEY` |

Every JSON response includes `status_code` and `request_id`.

## Security decisions

- The API key comes from the environment and is compared with `hash_equals`.
- CORS preflight does not require authentication; application requests do.
- The default CORS origin is local development rather than a wildcard.
- No secret value is committed in source or examples.

API keys are intentionally simple for this lab. A production service would add TLS termination, rate limiting, structured logs, secret rotation, authorization scopes, and persistent request tracing.

## Verification

```bash
php -l index.php
bash tests/smoke.sh
```

The smoke test launches PHP's built-in server and verifies successful, unauthorized, missing, and invalid requests.

## License

[MIT](LICENSE)
