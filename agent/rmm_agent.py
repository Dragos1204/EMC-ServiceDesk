import os
import platform
import socket
import subprocess
import sys
from datetime import datetime

import psutil
import requests


def get_hostname():
    return platform.node() or socket.gethostname()


def get_ip_address():
    try:
        with socket.socket(socket.AF_INET, socket.SOCK_DGRAM) as sock:
            sock.connect(("8.8.8.8", 80))
            return sock.getsockname()[0]
    except Exception:
        return "127.0.0.1"


def get_mac_address():
    try:
        mac = None
        for interface in psutil.net_if_addrs().values():
            for addr in interface:
                if addr.family == psutil.AF_LINK:
                    mac = addr.address
                    if mac != "00:00:00:00:00:00":
                        return mac
        return mac or "00:00:00:00:00:00"
    except Exception:
        return "00:00:00:00:00:00"


def get_metrics():
    return {
        "cpu_percent": round(psutil.cpu_percent(interval=1), 2),
        "ram_percent": round(psutil.virtual_memory().percent, 2),
    }


def send_telemetry(api_url, payload):
    response = requests.post(api_url, json=payload, timeout=10)
    response.raise_for_status()
    return response.json()


if __name__ == "__main__":
    api_url = os.getenv("RMM_API_URL", "http://localhost:8000/api/v1/rmm/telemetry")
    api_token = os.getenv("RMM_API_TOKEN", "")

    payload = {
        "hostname": get_hostname(),
        "ip_address": get_ip_address(),
        "mac_address": get_mac_address(),
        "status": "online",
        "cpu_percent": get_metrics()["cpu_percent"],
        "ram_percent": get_metrics()["ram_percent"],
    }

    if api_token:
        payload["api_token"] = api_token

    try:
        result = send_telemetry(api_url, payload)
        print(f"Telemetry sent successfully: {result}")
    except Exception as exc:
        print(f"Failed to send telemetry: {exc}")
        sys.exit(1)
