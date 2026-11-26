"""Evaluate a dealer sales workbook and return JSON for Laravel."""
import argparse
from collections import Counter, defaultdict
from datetime import date, datetime
from io import BytesIO
import json
from math import isfinite, sqrt
from pathlib import Path

from openpyxl import load_workbook

HEADERS = {"sales_date", "order_id", "branch", "quantity", "total_sales", "status"}
WEIGHTS = (0.30, 0.20, 0.10, 0.15, 0.15, 0.10)
COST_COLUMNS = {3, 4}
STATUSES = {"completed", "cancelled", "refund"}


def evaluate(path: Path) -> dict:
    workbook = load_workbook(BytesIO(path.read_bytes()), read_only=True, data_only=True)
    totals = Counter()
    branches = defaultdict(Counter)
    orders = set()
    try:
        rows = workbook["Sheet1"].values
        header = next(rows, ())
        if not HEADERS.issubset(header):
            raise ValueError("Kolom wajib tidak lengkap di Sheet1.")
        indexes = {key: header.index(key) for key in HEADERS}

        for line, row in enumerate(rows, 2):
            if all(value is None for value in row):
                continue
            record = {key: row[index] for key, index in indexes.items()}
            try:
                order = str(record["order_id"] or "").strip()
                branch = str(record["branch"] or "").strip()
                status = str(record["status"] or "").strip().lower()
                sales_date = record["sales_date"]
                if isinstance(sales_date, datetime):
                    sales_date = sales_date.date()
                if not isinstance(sales_date, date):
                    sales_date = date.fromisoformat(str(sales_date))
                amount = float(record["total_sales"])
                quantity = float(record["quantity"])
                if not order or not branch or status not in STATUSES or not isfinite(amount):
                    raise ValueError()
                if not quantity.is_integer() or quantity < 0:
                    raise ValueError()
            except (ValueError, TypeError) as error:
                raise ValueError(f"Data tidak valid pada baris {line}.") from error
            if order in orders:
                totals["duplicate"] += 1
                continue
            orders.add(order)
            for bucket in (totals, branches[branch]):
                bucket["transactions"] += 1
                bucket[status] += 1
                bucket["negative"] += amount < 0
                if status == "completed":
                    bucket["sales"] += amount
                    bucket["units"] += int(quantity)
                    bucket["h1" if sales_date.month <= 6 else "h2"] += amount
    finally:
        workbook.close()

    if not branches:
        raise ValueError("Sheet1 tidak berisi transaksi.")

    names = sorted(branches)
    matrix = []
    for name in names:
        data = branches[name]
        matrix.append((
            data["sales"],
            data["units"],
            data["sales"] / data["completed"] if data["completed"] else 0,
            data["cancelled"] / data["transactions"],
            data["refund"] / data["transactions"],
            data["h2"] / data["h1"] - 1 if data["h1"] else 0,
        ))

    columns = list(zip(*matrix))
    saw_reference = [min(col) if i in COST_COLUMNS else max(col) for i, col in enumerate(columns)]
    norms = [sqrt(sum(value ** 2 for value in col)) for col in columns]
    saw = []
    weighted = []
    for row in matrix:
        normalized = []
        for i, value in enumerate(row):
            reference = saw_reference[i]
            if i in COST_COLUMNS:
                normalized.append(reference / value if value else 1)
            else:
                normalized.append(value / reference if reference else 0)
        saw.append(sum(weight * value for weight, value in zip(WEIGHTS, normalized)))
        weighted.append([weight * value / norm if norm else 0 for weight, value, norm in zip(WEIGHTS, row, norms)])

    ideal = list(zip(*weighted))
    best = [min(col) if i in COST_COLUMNS else max(col) for i, col in enumerate(ideal)]
    worst = [max(col) if i in COST_COLUMNS else min(col) for i, col in enumerate(ideal)]
    topsis = []
    for row in weighted:
        distance_best = sqrt(sum((value - target) ** 2 for value, target in zip(row, best)))
        distance_worst = sqrt(sum((value - target) ** 2 for value, target in zip(row, worst)))
        denominator = distance_best + distance_worst
        topsis.append(distance_worst / denominator if denominator else 0.5)

    saw_rank = {index: rank for rank, index in enumerate(sorted(range(len(names)), key=lambda i: -saw[i]), 1)}
    topsis_rank = {index: rank for rank, index in enumerate(sorted(range(len(names)), key=lambda i: -topsis[i]), 1)}
    results = [{
        "branch": name,
        "criteria": list(matrix[i]),
        "saw_value": saw[i],
        "saw_rank": saw_rank[i],
        "topsis_value": topsis[i],
        "topsis_rank": topsis_rank[i],
    } for i, name in enumerate(names)]
    summary = {key: totals[key] for key in ("transactions", "completed", "cancelled", "refund", "negative", "duplicate", "sales", "units")}
    return {"summary": summary, "weights": dict(zip(("C1", "C2", "C3", "C4", "C5", "C6"), WEIGHTS)), "results": results}


if __name__ == "__main__":
    parser = argparse.ArgumentParser(description=__doc__)
    parser.add_argument("workbook", type=Path)
    args = parser.parse_args()
    try:
        print(json.dumps(evaluate(args.workbook), allow_nan=False))
    except (OSError, KeyError, ValueError) as error:
        parser.exit(1, f"{error}\n")
