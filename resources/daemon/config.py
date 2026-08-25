#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Configuration du daemon MyElec."""

import argparse
import os


class Config:
    def __init__(self):
        self.loglevel = 'info'
        self.callback = ''
        self.apikey = ''
        self.pid = ''
        self.port = '/dev/ttyUSB0'
        self.speed = 9600
        self.cycle = 5
        self.equipment_id = 0
        self.cos_phi = 0.95

    @staticmethod
    def parse():
        parser = argparse.ArgumentParser(description='MyElec Teleinfo Daemon')
        parser.add_argument('--loglevel', default='info', help='Niveau de log')
        parser.add_argument('--callback', required=True, help='URL callback Jeedom')
        parser.add_argument('--apikey', required=True, help='Cle API Jeedom')
        parser.add_argument('--pid', required=True, help='Chemin du fichier PID')
        parser.add_argument('--port', required=True, help='Port serie (ex: /dev/ttyUSB0)')
        parser.add_argument('--speed', type=int, default=9600, help='Vitesse baud')
        parser.add_argument('--cycle', type=int, default=5, help='Cycle de lecture en secondes')
        parser.add_argument('--equipment', type=int, default=0, help='ID equipement MyElec')
        parser.add_argument('--cos_phi', type=float, default=0.95, help='Cos phi pour conversion VA vers W')

        args = parser.parse_args()
        cfg = Config()
        cfg.loglevel = args.loglevel
        cfg.callback = args.callback
        cfg.apikey = args.apikey
        cfg.pid = args.pid
        cfg.port = args.port
        cfg.speed = args.speed
        cfg.cycle = args.cycle
        cfg.equipment_id = args.equipment
        cfg.cos_phi = args.cos_phi
        return cfg