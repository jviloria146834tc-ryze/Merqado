#!/usr/bin/env python3
"""
MERQADO batch unseen-customer DBSCAN cluster inference bridge.

Reads a JSON array of customer feature dicts from stdin (or a JSON file path
passed via argv[1]), applies vectorized np.log1p() to the four skewed
features while leaving category_diversity untransformed, scales with
scaler.joblib, predicts with cluster_mapper.joblib, and prints JSON to stdout.
"""

import json
import os
import sys
from pathlib import Path

import joblib
import numpy as np


def resolve_storage_dir() -> Path:
    env_dir = os.environ.get("MERQADO_STORAGE_DIR")
    if env_dir:
        return Path(env_dir)
    return Path(__file__).resolve().parent.parent / "storage" / "app" / "merqado"


def read_rows() -> list[dict]:
    if len(sys.argv) > 1 and sys.argv[1].strip():
        arg = sys.argv[1].strip()
        arg_path = Path(arg)
        if arg_path.is_file():
            return json.loads(arg_path.read_text(encoding="utf-8"))
        return json.loads(arg)
    raw = sys.stdin.read().strip()
    if not raw:
        raise ValueError("No JSON customer batch payload provided.")
    return json.loads(raw)


def main() -> int:
    try:
        rows = read_rows()
        if not isinstance(rows, list) or len(rows) == 0:
            print(json.dumps({"predictions": []}))
            return 0

        storage_dir = resolve_storage_dir()
        scaler_path = storage_dir / "scaler.joblib"
        mapper_path = storage_dir / "cluster_mapper.joblib"

        if not scaler_path.is_file() or not mapper_path.is_file():
            raise FileNotFoundError(
                f"Missing model artifacts in {storage_dir} (expected scaler.joblib and cluster_mapper.joblib)."
            )

        scaler = joblib.load(scaler_path)
        cluster_mapper = joblib.load(mapper_path)

        matrix = np.array(
            [
                [
                    max(0.0, float(row["total_views"])),
                    max(0.0, float(row["purchase_freq"])),
                    max(0.0, float(row["total_spend"])),
                    max(0.0, float(row["avg_item_price"])),
                    float(row["category_diversity"]),
                ]
                for row in rows
            ],
            dtype=np.float64,
        )

        # Apply log1p to views, frequency, spend, and avg_item_price; keep category_diversity untransformed.
        matrix[:, 0:4] = np.log1p(matrix[:, 0:4])

        scaled_matrix = scaler.transform(matrix)
        clusters = cluster_mapper.predict(scaled_matrix)

        predictions = [
            {
                "customer_ref": row.get("customer_ref"),
                "predicted_cluster": int(cluster_id),
            }
            for row, cluster_id in zip(rows, clusters)
        ]

        print(json.dumps({"predictions": predictions}))
        return 0
    except Exception as exc:
        print(json.dumps({"error": str(exc)}), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
