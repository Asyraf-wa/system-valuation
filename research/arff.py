"""Minimal ARFF reader for the PROMISE effort datasets (stdlib only)."""


def read_arff(path):
    """Return (attribute_names, rows); each row is a list of raw strings."""
    attrs, rows, in_data = [], [], False
    with open(path, encoding="utf-8") as fh:
        for raw in fh:
            line = raw.strip()
            if not line or line.startswith("%"):
                continue
            low = line.lower()
            if low.startswith("@attribute"):
                attrs.append(line.split()[1])
            elif low.startswith("@data"):
                in_data = True
            elif in_data:
                rows.append([v.strip() for v in line.split(",")])
    return attrs, rows


def column(attrs, rows, name):
    """Numeric column; '?' becomes None."""
    i = attrs.index(name)
    return [None if r[i] == "?" else float(r[i]) for r in rows]
