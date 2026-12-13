"""Check the public health contract without logging response bodies or credentials."""
import json
import os
import sys

FAILURES = {
    "auth_failed": "MySQL authentication rejected (1045); check runtime credentials and grants.",
    "db_not_found": "Database not found (1049); check configured database name.",
    "connection_failed": "Database connection failed; check hosting connectivity and runtime.",
    "runtime_missing": "Private runtime missing; check deployment layout.",
    "not_configured": "Database not configured; check private runtime configuration.",
    "db_error": "Database returned an error; inspect private hosting diagnostics.",
}


def diagnose(payload):
    if not isinstance(payload, dict) or payload.get("ok") is not True or payload.get("app") != "eging-gear-lab":
        return False, "health_invalid: unexpected application health response."
    status = payload.get("db")
    if status == "ok":
        return True, "ready (db=ok)."
    if isinstance(status, str) and status in FAILURES:
        return False, f"{status}: {FAILURES[status]}"
    return False, "health_invalid: missing or unrecognized database status."


def main():
    try:
        payload = json.load(sys.stdin)
    except (ValueError, UnicodeError):
        ready, message = False, "health_invalid: response is not valid JSON."
    else:
        ready, message = diagnose(payload)

    line = f"Database: {'READY' if ready else 'NOT READY'} - {message}"
    print(line, flush=True)
    if summary := os.environ.get("GITHUB_STEP_SUMMARY"):
        with open(summary, "a", encoding="utf-8") as handle:
            handle.write(line + "\n")
    if not ready:
        print(f"::error::{line}", flush=True)
    return 0 if ready else 1


if __name__ == "__main__":
    sys.exit(main())
