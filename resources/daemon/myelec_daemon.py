#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Daemon MyElec — Lecture Teleinfo et push vers Jeedom."""

import logging
import os
import signal
import sys
import time
from datetime import datetime, date, timezone, timedelta

import serial

from config import Config
from teleinfo_parser import TeleinfoParser
from jeedom_client import JeedomClient

RUNNING = True

MAX_CONSECUTIVE_ERRORS = 20
BACKOFF_BASE = 2
BACKOFF_MAX = 60


def signal_handler(signum, frame):
    global RUNNING
    logging.info('Signal recu, arret du daemon...')
    RUNNING = False


def _read_pid(pid_file):
    try:
        with open(pid_file, 'r') as f:
            return int(f.read().strip())
    except Exception:
        return None


def _is_running(pid):
    try:
        os.kill(pid, 0)
        return True
    except (OSError, ProcessLookupError):
        return False


def _cleanup(cfg, serial_conn=None):
    log = logging.getLogger('myelec.daemon')
    log.info('Arret du daemon MyElec')
    if serial_conn and serial_conn.is_open:
        try:
            serial_conn.close()
        except Exception:
            pass
    try:
        if os.path.exists(cfg.pid):
            os.remove(cfg.pid)
    except Exception:
        pass


def _open_serial(cfg, log):
    try:
        conn = serial.Serial(
            port=cfg.port,
            baudrate=cfg.speed,
            bytesize=serial.SEVENBITS,
            parity=serial.PARITY_EVEN,
            stopbits=serial.STOPBITS_ONE,
            timeout=2
        )
        log.info('Port serie ouvert: %s a %d baud', cfg.port, cfg.speed)
        return conn
    except (serial.SerialException, OSError) as e:
        log.error('Impossible d\'ouvrir le port serie %s: %s', cfg.port, str(e))
        return None


def main():
    global RUNNING

    cfg = Config.parse()

    log_level_map = {
        'debug': logging.DEBUG,
        'info': logging.INFO,
        'notice': logging.INFO,
        'warning': logging.WARNING,
        'error': logging.ERROR,
        'critical': logging.CRITICAL,
    }
    logging.basicConfig(
        level=log_level_map.get(cfg.loglevel.lower(), logging.INFO),
        format='%(asctime)s - %(name)s - %(levelname)s - %(message)s',
        datefmt='%Y-%m-%d %H:%M:%S'
    )
    log = logging.getLogger('myelec.daemon')

    pid_file = cfg.pid
    pid_dir = os.path.dirname(pid_file)
    if pid_dir and not os.path.exists(pid_dir):
        os.makedirs(pid_dir, exist_ok=True)

    old_pid = _read_pid(pid_file)
    if old_pid is not None:
        if _is_running(old_pid):
            log.error('Daemon deja en cours (PID: %d). Arret force.', old_pid)
            try:
                os.kill(old_pid, signal.SIGTERM)
                time.sleep(2)
                if _is_running(old_pid):
                    os.kill(old_pid, signal.SIGKILL)
            except Exception:
                pass
        else:
            log.info('PID file obsolete (PID: %d inactif), nettoyage.', old_pid)
            try:
                os.remove(pid_file)
            except Exception:
                pass

    with open(pid_file, 'w') as f:
        f.write(str(os.getpid()))
    log.info('Daemon MyElec demarre (PID: %d)', os.getpid())
    log.info('Callback: %s', cfg.callback)
    log.info('Port: %s @ %d baud', cfg.port, cfg.speed)
    log.info('Equipment ID: %d, Cycle: %ds', cfg.equipment_id, cfg.cycle)

    signal.signal(signal.SIGTERM, signal_handler)
    signal.signal(signal.SIGINT, signal_handler)

    client = JeedomClient(cfg.callback, cfg.apikey)
    if not client.test():
        log.error('Impossible de se connecter a Jeedom via callback')
        _cleanup(cfg)
        return
    log.info('Connexion Jeedom OK')

    serial_conn = _open_serial(cfg, log)
    if serial_conn is None:
        _cleanup(cfg)
        return

    last_read = 0
    frame_buffer = b''
    in_frame = False
    last_push = 0
    frame_count = 0
    line_buffer = b''
    mode_detected = None
    h_block = {}
    day_start_index = None
    day_start_date = None
    consecutive_errors = 0
    backoff = BACKOFF_BASE

    def enrich_push(data):
        nonlocal day_start_index, day_start_date
        tz_paris = timezone(timedelta(hours=2))
        data['last_update'] = datetime.now(tz_paris).strftime('%Y-%m-%d %H:%M:%S')
        if 'hchc' in data:
            data['hchc'] = round(data['hchc'] / 1000, 3)
        if 'hchp' in data:
            data['hchp'] = round(data['hchp'] / 1000, 3)
        if 'hchc' in data and 'hchp' in data:
            data['total_index'] = round(data['hchc'] + data['hchp'], 3)
        today = date.today()
        if day_start_date != today:
            day_start_date = today
            day_start_index = data.get('total_index')
        if day_start_index is not None and 'total_index' in data:
            data['consommation_jour'] = round(max(0, data['total_index'] - day_start_index), 3)
        return data

    while RUNNING:
        now = time.time()

        try:
            if not os.path.exists(cfg.port):
                raise OSError('Port serie %s introuvable' % cfg.port)

            if serial_conn and serial_conn.is_open and serial_conn.in_waiting > 0:
                raw = serial_conn.read(serial_conn.in_waiting)
                consecutive_errors = 0
                backoff = BACKOFF_BASE
                for byte in raw:
                    if mode_detected is None:
                        if byte == 0x02:
                            mode_detected = 'standard'
                            log.info('Mode detecte: standard (STX/ETX) @ %d baud', cfg.speed)
                        elif byte in (0x0A, 0x0D):
                            pass
                        else:
                            mode_detected = 'historical'
                            log.info('Mode detecte: historique - reouverture a 1200 baud')
                            try:
                                serial_conn.close()
                            except Exception:
                                pass
                            try:
                                serial_conn = serial.Serial(
                                    port=cfg.port,
                                    baudrate=1200,
                                    bytesize=serial.SEVENBITS,
                                    parity=serial.PARITY_EVEN,
                                    stopbits=serial.STOPBITS_ONE,
                                    timeout=2
                                )
                                log.info('Port serie reouvert a 1200 baud')
                            except (serial.SerialException, OSError) as e:
                                log.error('Echec reouverture a 1200 baud: %s', str(e))
                                RUNNING = False
                    if mode_detected == 'standard':
                        if byte == 0x02:
                            in_frame = True
                            frame_buffer = b''
                        elif byte == 0x03:
                            if in_frame and frame_buffer:
                                parsed = TeleinfoParser.parse_frame(frame_buffer)
                                if parsed:
                                    frame_count += 1
                                    log.debug('Trame #%d recue: %s', frame_count, str(parsed))
                                    if 'papp' in parsed:
                                        parsed['power_w'] = round(parsed['papp'] * cfg.cos_phi, 3)
                                    if (now - last_push) >= cfg.cycle:
                                        parsed = enrich_push(parsed)
                                        log.info('Push vers Jeedom: %s', str(parsed))
                                        client.push_values(cfg.equipment_id, parsed)
                                        last_push = now
                                    last_read = time.time()
                            in_frame = False
                            frame_buffer = b''
                        elif in_frame:
                            frame_buffer += bytes([byte])
                    else:
                        line_buffer += bytes([byte])
                        if byte == 0x0A or byte == 0x0D:
                            line = line_buffer.decode('ascii', errors='ignore').strip()
                            line_buffer = b''
                            if line:
                                parsed_line = TeleinfoParser.parse_line(line)
                                if parsed_line:
                                    name, value_str = parsed_line
                                    value = TeleinfoParser.convert_value(name, value_str)
                                    if value is not None and name in TeleinfoParser.FIELDS:
                                        logical_id, _ = TeleinfoParser.FIELDS[name]
                                        h_block[logical_id] = value
                                        last_read = time.time()
                            if h_block and (now - last_push) >= cfg.cycle:
                                push_data = dict(h_block)
                                if 'papp' in push_data:
                                    push_data['power_w'] = round(push_data['papp'] * cfg.cos_phi, 3)
                                if 'hchc' in push_data and 'hchp' in push_data:
                                    push_data['total_index'] = push_data['hchc'] + push_data['hchp']
                                push_data = enrich_push(push_data)
                                frame_count += 1
                                log.info('Trame #%d vers Jeedom: %s', frame_count, str(push_data))
                                client.push_values(cfg.equipment_id, push_data)
                                last_push = now
                                h_block = {}
            elif serial_conn and serial_conn.is_open and serial_conn.in_waiting == 0:
                if last_read > 0 and (now - last_read) > 30:
                    log.warning('Aucune trame recue depuis %ds', int(now - last_read))
                    last_read = now
        except (serial.SerialException, OSError) as e:
            consecutive_errors += 1
            log.error('Erreur serie (#%d): %s', consecutive_errors, str(e))

            if consecutive_errors >= MAX_CONSECUTIVE_ERRORS:
                log.critical('Trop d\'erreurs consecutives (%d). Arret du daemon.', consecutive_errors)
                break

            try:
                if serial_conn and serial_conn.is_open:
                    serial_conn.close()
                    log.info('Port serie ferme apres erreur')
            except Exception:
                pass

            log.info('Reconnexion dans %ds...', backoff)
            time.sleep(backoff)
            backoff = min(backoff * 2, BACKOFF_MAX)

            serial_conn = _open_serial(cfg, log)
            if serial_conn is None:
                log.error('Echec reconnexion, arret du daemon')
                break

        except Exception as e:
            consecutive_errors += 1
            log.error('Erreur inattendue (#%d): %s', consecutive_errors, str(e))

            if consecutive_errors >= MAX_CONSECUTIVE_ERRORS:
                log.critical('Trop d\'erreurs consecutives (%d). Arret du daemon.', consecutive_errors)
                break

            time.sleep(min(backoff, BACKOFF_MAX))
            backoff = min(backoff * 2, BACKOFF_MAX)

        time.sleep(0.05)

    _cleanup(cfg, serial_conn)


if __name__ == '__main__':
    main()
