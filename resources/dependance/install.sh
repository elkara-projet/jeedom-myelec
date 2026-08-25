#!/bin/bash
set -e
SCRIPT_DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
DAEMON_DIR="$SCRIPT_DIR/../daemon"
LOG_FILE="/var/log/myelec_dependance.log"

echo "=== Installation des dependances MyElec ===" | tee -a "$LOG_FILE"
apt-get update -qq 2>&1 | tee -a "$LOG_FILE"
apt-get install -y python3 python3-pip python3-venv 2>&1 | tee -a "$LOG_FILE"

if [ ! -d "$DAEMON_DIR/venv" ]; then
    python3 -m venv "$DAEMON_DIR/venv" 2>&1 | tee -a "$LOG_FILE"
fi

"$DAEMON_DIR/venv/bin/pip" install --upgrade pip 2>&1 | tee -a "$LOG_FILE"
"$DAEMON_DIR/venv/bin/pip" install pyserial 2>&1 | tee -a "$LOG_FILE"
"$DAEMON_DIR/venv/bin/python3" -c "import serial; print('pyserial OK')" 2>&1 | tee -a "$LOG_FILE"
echo "=== Dependances installees avec succes ===" | tee -a "$LOG_FILE"
