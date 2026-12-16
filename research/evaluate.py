"""Evaluate the effort models on local project data, by build category.

Usage (from the repo root):

    python3 research/evaluate.py [CSV] [--out FILE] [--include-estimates] [--min-fit N]
    python3 research/evaluate.py --synthetic FILE [--n N] [--seed S]

CSV is the anonymised dataset (data/local/projects.csv, columns as in
data/local/template.csv) or the private raw export. The default output is
models/evaluation-local.json, which the web page "Models" shows (F16).

Two parts:

1. Current models, out of sample. Each model in models/ predicts the effort of
   every local project it can size; the errors (MMRE, MdMRE, Pred(25), MAE, SA,
   coverage of the 80% range) and the bias (median actual / predicted) are
   reported overall and by build category. The models were fitted on foreign
   data, so this is a true test.
2. A local fit, once there is enough data (--min-fit, default 10 projects for a
   size method):
       ln(effort) = a + b ln(size) + c_ai_assisted + c_ai_generated + e
   by ordinary least squares, with leave-one-out cross-validation. exp(c) is the
   effort multiplier of each AI category against traditional builds, with a 95%
   confidence interval. A category with fewer than 3 projects gets no term.

--synthetic writes an invented dataset with known multipliers, so the
pipeline can be tested before real data exists. Its project IDs start with
SYN- and it must never be published or mixed with real data.

Formulas: log-linear effort model as in calibrate.py; UCP after Karner (1993)
and FP weights after IFPUG, as in crosscheck.py (docs/REFERENCES.md); accuracy
metrics MMRE, Pred(25) and SA as in calibrate.py (SA after Shepperd &
MacDonell 2012). Python stdlib only.
"""

import argparse
import csv
import json
import math
import random
import statistics
import sys
from pathlib import Path
from statistics import NormalDist

sys.path.insert(0, str(Path(__file__).resolve().parent))
from calibrate import Z80, mae_random_guess  # noqa: E402
from crosscheck import fp_size, ucp_size  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent
CATEGORIES = ["traditional", "ai_assisted", "ai_generated"]
MODELS = {"ucp": "ucp-karner", "fp": "fp-china", "loc": "loc-nasa93"}
LEVELS = ["simple", "average", "complex"]
FP_FUNCS = ["ilf", "eif", "ei", "eo", "eq"]
SCHEMA = "system-valuation/evaluation@0.1"


def num(row, key):
    """A number from a CSV cell, or None when empty or not a number."""
    raw = (row.get(key) or "").strip().replace(",", "")
    try:
        v = float(raw)
    except ValueError:
        return None
    return v if math.isfinite(v) else None


def sizes(row):
    """Every size the row allows: {method: size}. UCP factors are not collected, so they default to 3."""
    out = {}
    uc = {lvl: num(row, f"usecases_{lvl}") or 0 for lvl in LEVELS}
    if sum(uc.values()) > 0:
        actors = {lvl: num(row, f"actors_{lvl}") or 0 for lvl in LEVELS}
        out["ucp"] = ucp_size({"actors": actors, "use_cases": uc})
    unadjusted = num(row, "fp_unadjusted")
    if unadjusted and unadjusted > 0:
        out["fp"] = unadjusted
    else:
        # The form collects one count per function type, rated average.
        counts = {f: {"average": num(row, f"fp_{f}") or 0} for f in FP_FUNCS}
        fp = fp_size(counts)
        if fp > 0:
            out["fp"] = fp
    kloc = num(row, "kloc")
    if kloc and kloc > 0:
        out["loc"] = kloc
    return out


def load(path, include_estimates):
    rows, excluded = [], {"no_effort": 0, "no_category": 0, "effort_is_estimate": 0}
    with open(path, encoding="utf-8", newline="") as fh:
        for row in csv.DictReader(fh):
            effort = num(row, "effort_hours")
            if not effort or effort <= 0:
                excluded["no_effort"] += 1
            elif row.get("build_category") not in CATEGORIES:
                excluded["no_category"] += 1
            elif row.get("effort_source") == "estimate" and not include_estimates:
                excluded["effort_is_estimate"] += 1
            else:
                rows.append({"id": row.get("project_id", ""), "category": row["build_category"],
                             "effort": effort, "sizes": sizes(row)})
    return rows, excluded


def metrics(actual, predicted, inside=None):
    """Accuracy of point predictions; None when there are too few projects to say anything."""
    n = len(actual)
    if n == 0:
        return None
    mre = [abs(y - p) / y for y, p in zip(actual, predicted)]
    mae = statistics.fmean(abs(y - p) for y, p in zip(actual, predicted))
    out = {
        "n": n,
        "mmre": round(statistics.fmean(mre), 4),
        "mdmre": round(statistics.median(mre), 4),
        "pred25": round(sum(m <= 0.25 for m in mre) / n, 4),
        "mae_hours": round(mae, 1),
        # Median of actual / predicted: above 1 the model estimates too low, below 1 too high.
        "bias": round(statistics.median(y / p for y, p in zip(actual, predicted)), 4),
        "sa": round(1 - mae / mae_random_guess(actual), 4) if n >= 2 else None,
    }
    if inside is not None:
        out["coverage80"] = round(sum(inside) / n, 4)
    return out


def by_category(rows, actual, predicted, inside=None):
    result = {"all": metrics(actual, predicted, inside)}
    for cat in CATEGORIES:
        idx = [i for i, r in enumerate(rows) if r["category"] == cat]
        result[cat] = metrics([actual[i] for i in idx], [predicted[i] for i in idx],
                              None if inside is None else [inside[i] for i in idx])
    return result


def current_model(method, rows):
    """Out-of-sample test of the published model, with its own build-category defaults."""
    m = json.loads((ROOT / "models" / f"{MODELS[method]}-v0.1.json").read_text(encoding="utf-8"))
    c = m["coefficients"]
    actual, predicted, inside, per_row = [], [], [], []
    for r in rows:
        cat = m["build_category"][r["category"]]
        mu = c["a"] + c["b"] * math.log(r["sizes"][method]) + math.log(cat["effort_multiplier"])
        sigma = math.sqrt(c["sigma"] ** 2 + cat["extra_sigma"] ** 2)
        median = math.exp(mu)
        actual.append(r["effort"])
        predicted.append(median)
        inside.append(math.exp(mu - Z80 * sigma) <= r["effort"] <= math.exp(mu + Z80 * sigma))
        per_row.append({"id": r["id"], "size": round(r["sizes"][method], 4), "predicted_hours": round(median, 2)})
    return {
        "model": f"{m['id']}@{m['version']}",
        "accuracy": by_category(rows, actual, predicted, inside),
        "predictions": per_row,
    }


def solve(a, b):
    """Solve a x = b by Gaussian elimination with partial pivoting (a is small and square)."""
    n = len(b)
    m = [row[:] + [b[i]] for i, row in enumerate(a)]
    for col in range(n):
        piv = max(range(col, n), key=lambda r: abs(m[r][col]))
        if abs(m[piv][col]) < 1e-12:
            raise ValueError("singular matrix")
        m[col], m[piv] = m[piv], m[col]
        for r in range(n):
            if r != col:
                f = m[r][col] / m[col][col]
                m[r] = [x - f * y for x, y in zip(m[r], m[col])]
    return [m[i][n] / m[i][i] for i in range(n)]


def ols(x, y):
    """Least squares: coefficients, residual sigma and the inverse of X'X (for standard errors)."""
    k = len(x[0])
    xtx = [[sum(r[i] * r[j] for r in x) for j in range(k)] for i in range(k)]
    xty = [sum(r[i] * yi for r, yi in zip(x, y)) for i in range(k)]
    beta = solve(xtx, xty)
    resid = [yi - sum(bj * xj for bj, xj in zip(beta, r)) for r, yi in zip(x, y)]
    sigma = math.sqrt(sum(e * e for e in resid) / (len(y) - k))
    inv = [solve(xtx, [1.0 if i == j else 0.0 for i in range(k)]) for j in range(k)]
    return beta, sigma, inv


def local_fit(method, rows, min_fit):
    n = len(rows)
    counts = {cat: sum(r["category"] == cat for r in rows) for cat in CATEGORIES}
    if n < min_fit:
        return {"status": "not_enough_data", "n": n, "needed": min_fit, "by_category": counts}
    terms = [cat for cat in CATEGORIES[1:] if counts[cat] >= 3]
    if counts["traditional"] < 3:
        terms = []  # no baseline to compare against

    def design(r):
        return [1.0, math.log(r["sizes"][method])] + [1.0 if r["category"] == t else 0.0 for t in terms]

    x = [design(r) for r in rows]
    y = [math.log(r["effort"]) for r in rows]
    if n - len(x[0]) < 2:
        return {"status": "not_enough_data", "n": n, "needed": len(x[0]) + 2, "by_category": counts}
    try:
        beta, sigma, inv = ols(x, y)
    except ValueError:
        return {"status": "sizes_do_not_vary", "n": n, "by_category": counts}

    # Leave-one-out: refit without each project and predict it.
    predicted, inside = [], []
    for i in range(n):
        try:
            b_i, s_i, _ = ols(x[:i] + x[i + 1:], y[:i] + y[i + 1:])
        except (ValueError, ZeroDivisionError):
            return {"status": "not_enough_data", "n": n, "needed": n + 1, "by_category": counts}
        mu = sum(bj * xj for bj, xj in zip(b_i, x[i]))
        predicted.append(math.exp(mu))
        inside.append(math.exp(mu - Z80 * s_i) <= rows[i]["effort"] <= math.exp(mu + Z80 * s_i))

    z95 = NormalDist().inv_cdf(0.975)
    multipliers = {"traditional": {"value": 1.0, "low95": None, "high95": None, "basis": "baseline"}}
    for j, t in enumerate(terms, start=2):
        se = sigma * math.sqrt(inv[j][j])
        multipliers[t] = {"value": round(math.exp(beta[j]), 4), "low95": round(math.exp(beta[j] - z95 * se), 4),
                          "high95": round(math.exp(beta[j] + z95 * se), 4), "basis": "fitted"}
    for t in CATEGORIES[1:]:
        multipliers.setdefault(t, {"value": None, "low95": None, "high95": None, "basis": "too_few_projects"})
    return {
        "status": "fitted",
        "n": n,
        "by_category": counts,
        "formula": "ln(effort_hours) = a + b ln(size) + sum of c_category, e ~ Normal(0, sigma^2)",
        "coefficients": {"a": round(beta[0], 6), "b": round(beta[1], 6), "sigma": round(sigma, 6)},
        "effort_multiplier": multipliers,
        "accuracy": dict(by_category(rows, [r["effort"] for r in rows], predicted, inside),
                         method="leave-one-out cross-validation"),
    }


def evaluate(path, include_estimates=False, min_fit=10):
    rows, excluded = load(path, include_estimates)
    synthetic = any(r["id"].startswith("SYN-") for r in rows)
    methods = {}
    for method in MODELS:
        sized = [r for r in rows if method in r["sizes"]]
        if not sized:
            continue
        methods[method] = {"current": current_model(method, sized), "local_fit": local_fit(method, sized, min_fit)}
    return {
        "schema": SCHEMA,
        "synthetic": synthetic,
        "dataset": {"file": Path(path).name, "projects": len(rows), "excluded": excluded,
                    "include_estimates": include_estimates},
        "notes": [
            "Projects without effort, without a build category, or with estimated effort (unless included) are left out.",
            "UCP technical and environmental factors are not collected, so every factor is rated 3, as in the engine.",
            "bias = median of actual / predicted: above 1 the model estimates too low, below 1 too high.",
        ] + (["SYNTHETIC DATA: invented to test the pipeline. Not evidence about real projects."] if synthetic else []),
        "methods": methods,
    }


def synthetic(path, n=60, seed=20261216):
    """Invented projects with known truth: 20 h/UCP, b = 1, multipliers 1.0 / 0.8 / 0.6, sigma 0.4."""
    rng = random.Random(seed)
    truth = {"traditional": 1.0, "ai_assisted": 0.8, "ai_generated": 0.6}
    with open(ROOT / "data/local/template.csv", encoding="utf-8") as fh:
        columns = next(csv.reader(fh))
    with open(path, "w", encoding="utf-8", newline="") as fh:
        w = csv.DictWriter(fh, fieldnames=columns)
        w.writeheader()
        for i in range(n):
            cat = CATEGORIES[i % 3]
            u = {"actors_simple": rng.randint(0, 2), "actors_average": 0, "actors_complex": rng.randint(1, 4),
                 "usecases_simple": rng.randint(1, 8), "usecases_average": rng.randint(1, 10), "usecases_complex": rng.randint(0, 4)}
            size = ucp_size({"actors": {lvl: u[f"actors_{lvl}"] for lvl in LEVELS},
                             "use_cases": {lvl: u[f"usecases_{lvl}"] for lvl in LEVELS}})
            effort = 20 * size * truth[cat] * math.exp(rng.gauss(0, 0.4))
            w.writerow({**{c: "" for c in columns}, **u, "project_id": f"SYN-{i + 1:04d}", "build_category": cat,
                        "effort_hours": round(effort), "effort_source": "timesheet", "confidence": 4})
    return truth


def main(argv=None):
    p = argparse.ArgumentParser(description=__doc__.split("\n\n")[0])
    p.add_argument("csv", nargs="?", default=str(ROOT / "data/local/projects.csv"))
    p.add_argument("--out", default=str(ROOT / "models/evaluation-local.json"))
    p.add_argument("--include-estimates", action="store_true")
    p.add_argument("--min-fit", type=int, default=10)
    p.add_argument("--synthetic", metavar="FILE", help="write an invented test dataset and stop")
    p.add_argument("--n", type=int, default=60)
    p.add_argument("--seed", type=int, default=20261216)
    args = p.parse_args(argv)
    if args.synthetic:
        synthetic(args.synthetic, args.n, args.seed)
        print(f"wrote {args.synthetic} (synthetic, {args.n} projects)")
        return 0
    if not Path(args.csv).is_file():
        print(f"No dataset at {args.csv}. Export and review contributions first (docs/DEPLOY.md).", file=sys.stderr)
        return 1
    result = evaluate(args.csv, args.include_estimates, args.min_fit)
    if result["synthetic"] and Path(args.out).resolve() == (ROOT / "models/evaluation-local.json").resolve():
        print("Refusing to write synthetic results to models/evaluation-local.json; use --out.", file=sys.stderr)
        return 1
    Path(args.out).write_text(json.dumps(result, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
    for method, r in result["methods"].items():
        acc = r["current"]["accuracy"]["all"]
        fit = r["local_fit"]
        print(f"{method}: n={acc['n']} current {r['current']['model']} MdMRE={acc['mdmre']} bias={acc['bias']}; local fit: {fit['status']}")
        if fit["status"] == "fitted":
            print("   multipliers:", {k: v["value"] for k, v in fit["effort_multiplier"].items()})
    print(f"wrote {args.out}")
    return 0


if __name__ == "__main__":
    sys.exit(main())
