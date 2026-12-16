"""Calibrate provisional effort models from public PROMISE data.

Stdlib only. Run from the repository root:

    python3 research/calibrate.py

Writes models/*.json. Every model is a log-linear fit

    ln(effort_hours) = a + b * ln(size) + e,   e ~ N(0, sigma^2)

and carries its leave-one-out accuracy (MMRE, MdMRE, Pred(25), MAE, SA,
coverage of the 80% interval). See docs/REFERENCES.md [8], [15], [16] for why
MMRE alone is not enough and SA is reported.
"""

import csv
import hashlib
import json
import math
import statistics
import sys
from pathlib import Path

sys.path.insert(0, str(Path(__file__).resolve().parent))
from arff import column, read_arff  # noqa: E402

ROOT = Path(__file__).resolve().parent.parent
TODAY = "2026-12-16"
Z80 = 1.2815515655446004  # standard normal quantile for 0.90 (80% two-sided)
HOURS_PER_PERSON_MONTH = 152  # COCOMO definition, stated in nasa93.arff

# Assumptions, not data: no public dataset separates AI-assisted or
# AI-generated projects yet, and published evidence disagrees on direction
# (docs/REFERENCES.md [13] vs [14]). So the effort multiplier stays 1.0 and
# only the uncertainty widens. Replace once local data exists.
BUILD_CATEGORY_DEFAULTS = {
    "traditional": {"effort_multiplier": 1.0, "extra_sigma": 0.0},
    "ai_assisted": {"effort_multiplier": 1.0, "extra_sigma": 0.3},
    "ai_generated": {"effort_multiplier": 1.0, "extra_sigma": 0.5},
}


def sha256(path):
    return hashlib.sha256(path.read_bytes()).hexdigest()


def fit_loglinear(sizes, efforts):
    xs = [math.log(s) for s in sizes]
    ys = [math.log(e) for e in efforts]
    b, a = statistics.linear_regression(xs, ys)
    resid = [y - (a + b * x) for x, y in zip(xs, ys)]
    sigma = math.sqrt(sum(r * r for r in resid) / (len(xs) - 2))
    return a, b, sigma


def mae_random_guess(actuals):
    """Exact expected MAE of P0: predict each case with a random other case."""
    n = len(actuals)
    total = 0.0
    for i, yi in enumerate(actuals):
        total += sum(abs(yi - yj) for j, yj in enumerate(actuals) if j != i) / (n - 1)
    return total / n


def loocv(sizes, efforts):
    preds, inside = [], 0
    for i in range(len(sizes)):
        tr_s = sizes[:i] + sizes[i + 1:]
        tr_e = efforts[:i] + efforts[i + 1:]
        a, b, sigma = fit_loglinear(tr_s, tr_e)
        mu = a + b * math.log(sizes[i])
        preds.append(math.exp(mu))
        lo, hi = math.exp(mu - Z80 * sigma), math.exp(mu + Z80 * sigma)
        inside += lo <= efforts[i] <= hi
    mre = [abs(y - p) / y for y, p in zip(efforts, preds)]
    mae = statistics.fmean(abs(y - p) for y, p in zip(efforts, preds))
    return {
        "method": "leave-one-out cross-validation",
        "n": len(sizes),
        "mmre": round(statistics.fmean(mre), 4),
        "mdmre": round(statistics.median(mre), 4),
        "pred25": round(sum(m <= 0.25 for m in mre) / len(mre), 4),
        "mae_hours": round(mae, 1),
        "sa": round(1 - mae / mae_random_guess(efforts), 4),
        "coverage80": round(inside / len(sizes), 4),
    }


def model_doc(model_id, method, size_unit, sizes, efforts, source, notes):
    a, b, sigma = fit_loglinear(sizes, efforts)
    return {
        "schema": "system-valuation/model@0.1",
        "id": model_id,
        "version": "0.1.0",
        "method": method,
        "size_unit": size_unit,
        "effort_unit": "person_hours",
        "form": "loglinear",
        "formula": "effort_hours = exp(a) * size^b * exp(e), e ~ Normal(0, sigma^2)",
        "coefficients": {"a": round(a, 6), "b": round(b, 6), "sigma": round(sigma, 6)},
        "valid_size_range": [round(min(sizes), 3), round(max(sizes), 3)],
        "provisional": True,
        "calibration": {**source, "n": len(sizes), "date": TODAY, "script": "research/calibrate.py"},
        "accuracy": loocv(sizes, efforts),
        "build_category": BUILD_CATEGORY_DEFAULTS,
        "notes": notes,
    }


def fp_china():
    path = ROOT / "data/raw/china/china.arff"
    attrs, rows = read_arff(path)
    parts = ["Input", "Output", "Enquiry", "File", "Interface"]
    ufp = [sum(v) for v in zip(*(column(attrs, rows, p) for p in parts))]
    effort = column(attrs, rows, "Effort")
    pairs = [(s, e) for s, e in zip(ufp, effort) if s and s > 0 and e and e > 0]
    sizes, efforts = map(list, zip(*pairs))
    return model_doc(
        "fp-china", "fp", "unadjusted_function_points", sizes, efforts,
        {
            "dataset": "China (Fang Hon Yun), Zenodo doi:10.5281/zenodo.268446, CC BY 4.0",
            "file": "data/raw/china/china.arff",
            "sha256": sha256(path),
            "size": "Input + Output + Enquiry + File + Interface (unadjusted FP; Effort/size = PDR_UFP)",
            "target": "Effort (reported person-hours, not N_effort)",
            "excluded": len(ufp) - len(sizes),
        },
        [
            "Projects are from Chinese companies; productivity in Malaysia may differ.",
            "Provisional until recalibrated with local data (TODO Phase 3).",
        ],
    )


def loc_nasa93():
    path = ROOT / "data/raw/nasa93/nasa93.arff"
    attrs, rows = read_arff(path)
    kloc = column(attrs, rows, "equivphyskloc")
    months = column(attrs, rows, "act_effort")
    pairs = [(k, m * HOURS_PER_PERSON_MONTH) for k, m in zip(kloc, months) if k and m]
    sizes, efforts = map(list, zip(*pairs))
    return model_doc(
        "loc-nasa93", "loc", "ksloc", sizes, efforts,
        {
            "dataset": "NASA93 (Tim Menzies), Zenodo doi:10.5281/zenodo.268419, CC BY 4.0",
            "file": "data/raw/nasa93/nasa93.arff",
            "sha256": sha256(path),
            "size": "equivphyskloc (thousand equivalent physical source lines)",
            "target": f"act_effort (person-months) x {HOURS_PER_PERSON_MONTH} hours",
            "excluded": len(kloc) - len(sizes),
        },
        [
            "NASA projects from 1971-1987: aerospace, mostly embedded; far from typical business systems.",
            "LOC is only known after the code exists; use for checking finished systems, not quoting.",
        ],
    )


def silhavy_evidence():
    """Check Karner's 20 h/UCP against the Silhavy UCP benchmark (71 projects).

    The data cannot calibrate the model: effort barely varies (about 5,800 to
    8,000 hours) and is not correlated with UCP, so a fitted slope would claim
    effort is independent of size. It is used only as external evidence.
    """
    path = ROOT / "data/raw/ucp-silhavy/UCP_Dataset.csv"
    with open(path, encoding="utf-8", newline="") as fh:
        rows = list(csv.DictReader(fh, delimiter=";"))
    num = lambda s: float(s.replace(",", "."))  # noqa: E731 - decimal comma in the source file
    ucp = [(num(r["UAW"]) + num(r["UUCW"])) * num(r["TCF"]) * num(r["ECF"]) for r in rows]
    effort = [num(r["Real_Effort_Person_Hours"]) for r in rows]
    per_ucp = sorted(e / u for e, u in zip(effort, ucp))
    karner = [20 * u for u in ucp]
    mre = [abs(e - k) / e for e, k in zip(effort, karner)]
    # Spread of the fixed 20 h/UCP line in log space: nothing is fitted, so divide by n.
    log_resid = [math.log(e / k) for e, k in zip(effort, karner)]
    sigma_karner = math.sqrt(sum(r * r for r in log_resid) / len(log_resid))
    mae = statistics.fmean(abs(e - k) for e, k in zip(effort, karner))
    q = statistics.quantiles(per_ucp, n=10)
    return {
        "dataset": "Silhavy, Silhavy & Prokopova, Use Case Points Benchmark Dataset, Zenodo doi:10.5281/zenodo.344959, CC BY 4.0",
        "file": "data/raw/ucp-silhavy/UCP_Dataset.csv",
        "sha256": sha256(path),
        "n": len(rows),
        "hours_per_ucp": {"p10": round(q[0], 1), "median": round(statistics.median(per_ucp), 1), "p90": round(q[-1], 1)},
        "effort_hours_range": [min(effort), max(effort)],
        "ucp_range": [round(min(ucp), 1), round(max(ucp), 1)],
        "correlation_log_ucp_log_effort": round(statistics.correlation([math.log(u) for u in ucp], [math.log(e) for e in effort]), 3),
        "karner_20_accuracy": {
            "mmre": round(statistics.fmean(mre), 4),
            "mdmre": round(statistics.median(mre), 4),
            "pred25": round(sum(m <= 0.25 for m in mre) / len(mre), 4),
            "sa": round(1 - mae / mae_random_guess(effort), 4),
        },
        "karner_20_log_sigma": round(sigma_karner, 6),
        "conclusion": "Median hours per UCP is close to Karner's 20, but effort is not correlated with UCP in this data, "
        "so it is not used to fit a or b. The spread of Karner's line on these projects (karner_20_log_sigma) "
        "is used as sigma.",
    }


def ucp_karner():
    evidence = silhavy_evidence()
    sigma = evidence["karner_20_log_sigma"]
    return {
        "schema": "system-valuation/model@0.1",
        "id": "ucp-karner",
        "version": "0.1.2",
        "method": "ucp",
        "size_unit": "use_case_points",
        "effort_unit": "person_hours",
        "form": "loglinear",
        "formula": "effort_hours = exp(a) * size^b * exp(e), e ~ Normal(0, sigma^2)",
        "coefficients": {"a": round(math.log(20), 6), "b": 1.0, "sigma": sigma},
        "valid_size_range": None,
        "provisional": True,
        "calibration": {
            "dataset": None,
            "n": 0,
            "date": TODAY,
            "script": "research/calibrate.py",
            "basis": "Karner (1993) productivity factor of 20 person-hours per UCP (docs/REFERENCES.md [4]).",
            "sigma_basis": "Spread of Karner's 20 h/UCP on the 71 Silhavy projects: root mean square of "
            "ln(actual / (20 * UCP)). Before 0.1.2 sigma was borrowed from fp-china and loc-nasa93 (0.9356), "
            "which made ranges about three times wider than this evidence supports.",
        },
        "accuracy": None,
        "evidence": evidence,
        "build_category": BUILD_CATEGORY_DEFAULTS,
        "notes": [
            "Uncalibrated. Karner validated the method on only a few projects.",
            "External check on 71 projects (Silhavy et al.): see evidence. The data supports the 20 h/UCP level "
            "but cannot calibrate the slope.",
            "Sigma may be too narrow for small local projects: the Silhavy projects are large (about 110 to 660 UCP), "
            "come from few organisations and their effort varies little (about 5,800 to 8,000 hours). "
            "Recalibrate with local data.",
        ],
    }


def main():
    fp = fp_china()
    loc = loc_nasa93()
    ucp = ucp_karner()
    for doc in (fp, loc, ucp):
        out = ROOT / "models" / f"{doc['id']}-v{doc['version'][:3]}.json"
        out.write_text(json.dumps(doc, indent=2, ensure_ascii=False) + "\n", encoding="utf-8")
        print(out.relative_to(ROOT), doc["coefficients"], doc["accuracy"])


if __name__ == "__main__":
    main()
