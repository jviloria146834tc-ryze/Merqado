#!/usr/bin/env python3
"""
MERQADO single-customer DBSCAN cluster inference bridge.

Loads scaler.joblib and cluster_mapper.joblib from storage/app/merqado/,
applies np.log1p() to total_views, purchase_freq, total_spend, and avg_item_price
(leaving category_diversity untransformed), and outputs JSON to stdout.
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


def read_payload() -> dict:
    if len(sys.argv) > 1 and sys.argv[1].strip():
        return json.loads(sys.argv[1])
    raw = sys.stdin.read().strip()
    if not raw:
        raise ValueError("No JSON customer payload provided.")
    return json.loads(raw)


def main() -> int:
    try:
        payload = read_payload()
        storage_dir = resolve_storage_dir()

        scaler_path = storage_dir / "scaler.joblib"
        mapper_path = storage_dir / "cluster_mapper.joblib"

        if not scaler_path.is_file() or not mapper_path.is_file():
            raise FileNotFoundError(
                f"Missing model artifacts in {storage_dir} (expected scaler.joblib and cluster_mapper.joblib)."
            )

        scaler = joblib.load(scaler_path)
        cluster_mapper = joblib.load(mapper_path)

        features = np.array(
            [[
                np.log1p(max(0.0, float(payload["total_views"]))),
                np.log1p(max(0.0, float(payload["purchase_freq"]))),
                np.log1p(max(0.0, float(payload["total_spend"]))),
                np.log1p(max(0.0, float(payload["avg_item_price"]))),
                float(payload["category_diversity"]),
            ]],
            dtype=np.float64,
        )

        scaled_features = scaler.transform(features)
        predicted_cluster = int(cluster_mapper.predict(scaled_features)[0])

        print(json.dumps({"predicted_cluster": predicted_cluster}))
        return 0
    except Exception as exc:
        print(json.dumps({"error": str(exc)}), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
