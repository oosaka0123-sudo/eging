"""Offline regression tests for the production DB monitor (no network or secrets)."""
import json
import os
from pathlib import Path
import subprocess
import sys
import unittest

CHECK = Path(__file__).with_name("check-database-readiness.py")
BASE = {"ok": True, "app": "eging-gear-lab"}


class ReadinessTests(unittest.TestCase):
    def run_check(self, body):
        env = dict(os.environ)
        env.pop("GITHUB_STEP_SUMMARY", None)
        return subprocess.run([sys.executable, str(CHECK)], input=body, text=True,
                              capture_output=True, env=env, check=False)

    def test_ready(self):
        result = self.run_check(json.dumps({**BASE, "db": "ok"}))
        self.assertEqual(result.returncode, 0)
        self.assertIn("Database: READY", result.stdout)
        self.assertNotIn("::error::", result.stdout)

    def test_known_failure_statuses(self):
        for status in ("auth_failed", "db_not_found", "connection_failed",
                       "runtime_missing", "not_configured", "db_error"):
            with self.subTest(status=status):
                result = self.run_check(json.dumps({**BASE, "db": status}))
                self.assertEqual(result.returncode, 1)
                self.assertIn("Database: NOT READY", result.stdout)
                self.assertIn("::error::", result.stdout)
                self.assertIn(status, result.stdout)

    def test_invalid_responses_fail_without_echoing_input(self):
        invalid = [
            "not JSON PRIVATE_MARKER",
            json.dumps([BASE]),
            json.dumps({**BASE, "db": "PRIVATE_MARKER\n::error::injected"}),
            json.dumps(BASE),
            json.dumps({**BASE, "db": ["ok"]}),
            json.dumps({**BASE, "db": None}),
            json.dumps({**BASE, "ok": 1, "db": "ok"}),
            json.dumps({**BASE, "ok": False, "db": "ok"}),
            json.dumps({**BASE, "app": "PRIVATE_MARKER", "db": "ok"}),
            json.dumps({**BASE, "db": "ok"}) + "\n{}",
        ]
        for body in invalid:
            with self.subTest(body=body):
                result = self.run_check(body)
                self.assertEqual(result.returncode, 1)
                self.assertIn("health_invalid", result.stdout)
                self.assertNotIn("PRIVATE_MARKER", result.stdout + result.stderr)
                self.assertNotIn("injected", result.stdout + result.stderr)


if __name__ == "__main__":
    unittest.main(verbosity=2)
