#!/usr/bin/env python3
"""
MERQADO single-customer DBSCAN cluster inference bridge.

Loads scaler.joblib and cluster_mapper.joblib from storage/app/merqado/,
applies np.log1p() to all 5 behavioral features to match Colab preprocessing,
scales with StandardScaler, predicts via KNeighborsClassifier, and outputs JSON.
"""

import argparse
import json
import os
import sys
import warnings
from pathlib import Path

warnings.filterwarnings("ignore")

import joblib
import numpy as np


def resolve_storage_dir(cli_dir: str | None) -> Path:
    if cli_dir:
        return Path(cli_dir)
    env_dir = os.environ.get("MERQADO_STORAGE_DIR")
    if env_dir:
        return Path(env_dir)
    return Path(__file__).resolve().parent.parent / "storage" / "app" / "merqado"


def read_payload(positional_payload: str | None) -> dict:
    if positional_payload and positional_payload.strip():
        return json.loads(positional_payload)
    raw = sys.stdin.read().strip()
    if not raw:
        raise ValueError("No JSON customer payload provided.")
    return json.loads(raw)


def main() -> int:
    try:
        parser = argparse.ArgumentParser(description="MERQADO single customer predictor")
        parser.add_argument("payload", nargs="?", default=None, help="Optional JSON payload string")
        parser.add_argument("--storage-dir", dest="storage_dir", default=None, help="Path to merqado artifacts")
        args = parser.parse_args()

        payload = read_payload(args.payload)
        storage_dir = resolve_storage_dir(args.storage_dir)

        scaler_path = storage_dir / "scaler.joblib"
        mapper_path = storage_dir / "cluster_mapper.joblib"

        if not scaler_path.is_file() or not mapper_path.is_file():
            raise FileNotFoundError(
                f"Missing model artifacts in {storage_dir} (expected scaler.joblib and cluster_mapper.joblib)."
            )

        scaler = joblib.load(scaler_path)
        cluster_mapper = joblib.load(mapper_path)

        raw_features = np.array(
            [[
                max(0.0, float(payload["total_views"])),
                max(0.0, float(payload["purchase_freq"])),
                max(0.0, float(payload["total_spend"])),
                max(0.0, float(payload["avg_item_price"])),
                max(0.0, float(payload["category_diversity"])),
            ]],
            dtype=np.float64,
        )

        transformed = np.log1p(raw_features)
        scaled_features = scaler.transform(transformed)
        predicted_cluster = int(cluster_mapper.predict(scaled_features)[0])

        print(json.dumps({"predicted_cluster": predicted_cluster}))
        return 0
    except Exception as exc:
        print(json.dumps({"error": str(exc)}), file=sys.stderr)
        return 1


if __name__ == "__main__":
    sys.exit(main())
