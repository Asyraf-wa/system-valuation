"""Tests for evaluate.py (stdlib unittest). Run from the repo root: python3 -m unittest research/test_evaluate.py"""

import csv
import json
import sys
import tempfile
import unittest
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
import evaluate  # noqa: E402


class EvaluateTest(unittest.TestCase):
    def setUp(self):
        self.tmp = tempfile.TemporaryDirectory()
        self.dir = Path(self.tmp.name)

    def tearDown(self):
        self.tmp.cleanup()

    def write(self, rows):
        path = self.dir / "data.csv"
        with open(evaluate.ROOT / "data/local/template.csv", encoding="utf-8") as fh:
            columns = next(csv.reader(fh))
        with open(path, "w", encoding="utf-8", newline="") as fh:
            w = csv.DictWriter(fh, fieldnames=columns)
            w.writeheader()
            for r in rows:
                w.writerow({**{c: "" for c in columns}, **r})
        return path

    def test_recovers_known_multipliers_from_synthetic_data(self):
        path = self.dir / "syn.csv"
        truth = evaluate.synthetic(path, n=90)
        fit = evaluate.evaluate(path)["methods"]["ucp"]["local_fit"]
        self.assertEqual("fitted", fit["status"])
        for cat in ("ai_assisted", "ai_generated"):
            m = fit["effort_multiplier"][cat]
            self.assertLessEqual(m["low95"], truth[cat], cat)
            self.assertGreaterEqual(m["high95"], truth[cat], cat)
        self.assertAlmostEqual(1.0, fit["coefficients"]["b"], delta=0.3)

    def test_current_model_prediction_matches_the_engine_formula(self):
        # 2 complex actors, 4 average use cases, all factors 3: UCP = (6 + 40) * TCF 1.02 * ECF 0.995 = 46.6854
        path = self.write([{"project_id": "SV-0001", "build_category": "traditional", "effort_hours": "900",
                            "effort_source": "timesheet", "actors_complex": "2", "usecases_average": "4"}])
        cur = evaluate.evaluate(path)["methods"]["ucp"]["current"]
        self.assertAlmostEqual(46.6854, cur["predictions"][0]["size"], places=6)
        self.assertAlmostEqual(20 * 46.6854, cur["predictions"][0]["predicted_hours"], places=1)
        self.assertAlmostEqual(900 / (20 * 46.6854), cur["accuracy"]["all"]["bias"], places=3)

    def test_small_data_is_not_fitted_and_rows_are_filtered(self):
        base = {"build_category": "traditional", "effort_source": "timesheet", "usecases_average": "3"}
        path = self.write([
            {**base, "project_id": "SV-0001", "effort_hours": "500"},
            {**base, "project_id": "SV-0002", "effort_hours": ""},
            {**base, "project_id": "SV-0003", "effort_hours": "400", "effort_source": "estimate"},
            {**base, "project_id": "SV-0004", "effort_hours": "400", "build_category": ""},
        ])
        result = evaluate.evaluate(path)
        self.assertEqual({"no_effort": 1, "no_category": 1, "effort_is_estimate": 1}, result["dataset"]["excluded"])
        self.assertEqual("not_enough_data", result["methods"]["ucp"]["local_fit"]["status"])
        self.assertFalse(result["synthetic"])
        self.assertEqual(2, evaluate.evaluate(path, include_estimates=True)["dataset"]["projects"])

    def test_category_with_few_projects_gets_no_multiplier(self):
        path = self.dir / "syn.csv"
        evaluate.synthetic(path, n=30)
        rows = list(csv.DictReader(open(path, encoding="utf-8")))
        kept = [r for r in rows if r["build_category"] != "ai_generated"] + [r for r in rows if r["build_category"] == "ai_generated"][:2]
        fit = evaluate.evaluate(self.write(kept))["methods"]["ucp"]["local_fit"]
        self.assertEqual("fitted", fit["status"])
        self.assertEqual("too_few_projects", fit["effort_multiplier"]["ai_generated"]["basis"])
        self.assertEqual("fitted", fit["effort_multiplier"]["ai_assisted"]["basis"])

    def test_refuses_to_publish_synthetic_results(self):
        path = self.dir / "syn.csv"
        evaluate.synthetic(path, n=12)
        self.assertEqual(1, evaluate.main([str(path)]))
        out = self.dir / "out.json"
        self.assertEqual(0, evaluate.main([str(path), "--out", str(out)]))
        self.assertTrue(json.loads(out.read_text())["synthetic"])

    def test_fixture_is_up_to_date(self):
        fixture = evaluate.ROOT / "tests/fixtures/evaluation-synthetic.json"
        fresh = evaluate.evaluate(evaluate.ROOT / "tests/fixtures/local-synthetic.csv")
        self.assertEqual(json.loads(fixture.read_text(encoding="utf-8")), json.loads(json.dumps(fresh)),
                         "run: python3 research/evaluate.py tests/fixtures/local-synthetic.csv --out tests/fixtures/evaluation-synthetic.json")


if __name__ == "__main__":
    unittest.main()
