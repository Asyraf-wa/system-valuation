"""Write tests/fixtures/crosscheck.json: inputs plus values computed here in
Python, independently of the PHP engine. tests/CrossCheckTest.php runs the PHP
engine on the same inputs and must get the same numbers.

    python3 research/crosscheck.py
"""

import json
import math
from pathlib import Path
from statistics import NormalDist

ROOT = Path(__file__).resolve().parent.parent

ACTOR_W = {"simple": 1, "average": 2, "complex": 3}
UC_W = {"simple": 5, "average": 10, "complex": 15}
TCF_W = [2, 1, 1, 1, 1, 0.5, 0.5, 2, 1, 1, 1, 1, 1]
ECF_W = [1.5, 0.5, 1, 0.5, 1, 2, -1, -1]
FP_W = {
    "ilf": {"low": 7, "average": 10, "high": 15},
    "eif": {"low": 5, "average": 7, "high": 10},
    "ei": {"low": 3, "average": 4, "high": 6},
    "eo": {"low": 4, "average": 5, "high": 7},
    "eq": {"low": 3, "average": 4, "high": 6},
}


def model(model_id):
    return json.loads((ROOT / "models" / f"{model_id}-v0.1.json").read_text())


def ucp_size(u):
    uaw = sum(ACTOR_W[k] * u["actors"].get(k, 0) for k in ACTOR_W)
    uucw = sum(UC_W[k] * u["use_cases"].get(k, 0) for k in UC_W)
    tcf = 0.6 + 0.01 * sum(w * r for w, r in zip(TCF_W, u.get("technical_factors", [3] * 13)))
    ecf = 1.4 - 0.03 * sum(w * r for w, r in zip(ECF_W, u.get("environmental_factors", [3] * 8)))
    return (uaw + uucw) * tcf * ecf


def fp_size(f):
    if "unadjusted" in f:
        return f["unadjusted"]
    return sum(FP_W[t][lvl] * f.get(t, {}).get(lvl, 0) for t in FP_W for lvl in FP_W[t])


def effort(m, size, category, confidence, own=()):
    c = m["coefficients"]
    cat = m["build_category"][category]
    a, sigma2 = c["a"], c["sigma"] ** 2
    if own:
        a = sum(math.log(p["hours"] / p["size"] ** c["b"] / m["build_category"][p["build_category"]]["effort_multiplier"]) for p in own) / len(own)
        sigma2 += sigma2 / len(own)
    mu = a + c["b"] * math.log(size) + math.log(cat["effort_multiplier"])
    sigma = math.sqrt(sigma2 + cat["extra_sigma"] ** 2)
    z = NormalDist().inv_cdf(0.5 + confidence / 2)
    return {"low": math.exp(mu - z * sigma), "median": math.exp(mu), "high": math.exp(mu + z * sigma)}


def value(v):
    low = high = cash = 0.0
    for b in v["benefits"]:
        if b["type"] == "time_saving":
            h, r = b["hours_per_year"], b["rate_myr_hour"]
            hl, hh = (h["low"], h["high"]) if isinstance(h, dict) else (h, h)
            rl, rh = (r["low"], r["high"]) if isinstance(r, dict) else (r, r)
            ml, mh = hl * rl, hh * rh
        else:
            m = b["myr_per_year"]
            ml, mh = (m["low"], m["high"]) if isinstance(m, dict) else (m, m)
        low += ml
        high += mh
        cash += (ml + mh) / 2 * b.get("cash_share", 1)
    factor = sum(1 / (1 + v["discount_rate"]) ** t for t in range(1, v["years"] + 1))
    return {"low": low * factor, "mid": (low + high) / 2 * factor, "high": high * factor, "cash_mid": cash * factor}


CASES = [
    {
        "name": "ucp_ai_generated_90",
        "input": {
            "schema": "system-valuation/input@0.1",
            "project": {"build_category": "ai_generated"},
            "size": {"method": "ucp", "ucp": {
                "actors": {"simple": 2, "average": 1, "complex": 4},
                "use_cases": {"simple": 5, "average": 7, "complex": 3},
                "technical_factors": [5, 4, 3, 2, 1, 0, 1, 2, 3, 4, 5, 0, 2],
                "environmental_factors": [4, 1, 5, 2, 3, 4, 0, 5],
            }},
            "cost": {"rate_myr_hour": 60},
            "value": {"benefits": [
                {"type": "time_saving", "hours_per_year": {"low": 500, "high": 900}, "rate_myr_hour": {"low": 30, "high": 45}},
                {"type": "revenue", "myr_per_year": 20000},
            ], "years": 5, "discount_rate": 0.1},
            "options": {"confidence": 0.9},
        },
    },
    {
        "name": "fp_traditional_80",
        "input": {
            "schema": "system-valuation/input@0.1",
            "project": {"build_category": "traditional"},
            "size": {"method": "fp", "fp": {
                "ilf": {"low": 3, "average": 2, "high": 1},
                "eif": {"average": 2},
                "ei": {"low": 6, "high": 2},
                "eo": {"average": 4},
                "eq": {"low": 5},
            }},
            "cost": {"rate_myr_hour": {"low": 50, "high": 90}},
        },
    },
    {
        "name": "loc_ai_assisted_80",
        "input": {
            "schema": "system-valuation/input@0.1",
            "project": {"build_category": "ai_assisted"},
            "size": {"method": "loc", "loc": {"kloc": 42.5}},
            "cost": {"rate_myr_hour": 100},
        },
    },
    {
        "name": "fp_own_projects_cash_share",
        "input": {
            "schema": "system-valuation/input@0.1",
            "project": {"build_category": "ai_assisted"},
            "size": {"method": "fp", "fp": {"unadjusted": 180}},
            "own_projects": [
                {"size": 120, "hours": 700, "build_category": "traditional"},
                {"size": 260, "hours": 1900, "build_category": "ai_assisted"},
                {"size": 90, "hours": 410, "build_category": "ai_assisted"},
            ],
            "cost": {"rate_myr_hour": 60},
            "value": {"benefits": [
                {"type": "time_saving", "hours_per_year": {"low": 800, "high": 1200}, "rate_myr_hour": 25, "cash_share": 0.35},
                {"type": "cost_reduction", "myr_per_year": 6000},
            ], "years": 4, "discount_rate": 0.07},
        },
    },
]


def main():
    fixtures = []
    for case in CASES:
        inp = case["input"]
        method = inp["size"]["method"]
        conf = inp.get("options", {}).get("confidence", 0.8)
        m = model({"ucp": "ucp-karner", "fp": "fp-china", "loc": "loc-nasa93"}[method])
        size = {"ucp": lambda: ucp_size(inp["size"]["ucp"]),
                "fp": lambda: fp_size(inp["size"]["fp"]),
                "loc": lambda: inp["size"]["loc"]["kloc"]}[method]()
        expected = {"size": size, "effort_hours": effort(m, size, inp["project"]["build_category"], conf, inp.get("own_projects", []))}
        if "value" in inp:
            expected["value_myr"] = value(inp["value"])
        fixtures.append({"name": case["name"], "input": inp, "expected": expected})
    out = ROOT / "tests/fixtures/crosscheck.json"
    out.write_text(json.dumps(fixtures, indent=2) + "\n", encoding="utf-8")
    print(out.relative_to(ROOT), len(fixtures), "cases")


if __name__ == "__main__":
    main()
