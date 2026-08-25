#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Parser de trames Teleinfo Linky mode standard (9600 baud)."""


class TeleinfoParser:
    FIELDS = {
        'PAPP': ('papp', 'int'),
        'IINST': ('iinst', 'int'),
        'IMAX': ('imax', 'int'),
        'ISOUSC': ('isousc', 'int'),
        'HCHC': ('hchc', 'int'),
        'HCHP': ('hchp', 'int'),
        'PTEC': ('ptec', 'string'),
    }

    VALIDATORS = {
        'papp': lambda v: 0 <= v <= 50000,
        'iinst': lambda v: 0 <= v <= 200,
        'imax': lambda v: 0 <= v <= 200,
        'isousc': lambda v: 0 <= v <= 200,
        'hchc': lambda v: v >= 0,
        'hchp': lambda v: v >= 0,
    }

    @staticmethod
    def validate_checksum(line):
        """Valide le checksum d'une ligne teleinfo.
        Checksum = (XOR de tous les caracteres hors \\r et checksum) AND 0x3F + 0x20.
        Retourne True si valide ou si la ligne est trop courte pour tester."""
        if not line or len(line) < 4:
            return True
        try:
            data_part = line[:-1]
            checksum_char = line[-1]
            calc = 0
            for c in data_part:
                calc ^= ord(c)
            calc = (calc & 0x3F) + 0x20
            return calc == ord(checksum_char)
        except Exception:
            return True

    @staticmethod
    def parse_line(line):
        """Parse une ligne de trame teleinfo.
        Format: NOM VALEUR checksum
        Retourne (nom, valeur) ou None si invalide."""
        if not line:
            return None
        line = line.strip()
        if not line:
            return None
        parts = line.split()
        if len(parts) < 2:
            return None

        name = parts[0]
        value_str = parts[1]

        return (name, value_str)

    @staticmethod
    def convert_value(name, value_str):
        """Convertit une valeur teleinfo en type Python."""
        if name in TeleinfoParser.FIELDS:
            _, target_type = TeleinfoParser.FIELDS[name]
            try:
                if target_type == 'int':
                    return int(value_str)
                else:
                    return value_str.strip().rstrip('.')
            except (ValueError, TypeError):
                return None
        return None

    @staticmethod
    def parse_frame(raw_frame):
        """Parse une trame teleinfo complete (entre STX et ETX).
        Retourne un dict {logical_id: value}."""
        result = {}
        try:
            text = raw_frame.decode('ascii', errors='ignore')
        except Exception:
            return result

        for line in text.split('\n'):
            line = line.strip('\r\n\r ')
            if not line:
                continue
            parsed = TeleinfoParser.parse_line(line)
            if parsed is None:
                continue
            name, value_str = parsed
            value = TeleinfoParser.convert_value(name, value_str)
            if value is not None and name in TeleinfoParser.FIELDS:
                logical_id, _ = TeleinfoParser.FIELDS[name]
                if logical_id in TeleinfoParser.VALIDATORS:
                    try:
                        if not TeleinfoParser.VALIDATORS[logical_id](value):
                            continue
                    except (ValueError, TypeError):
                        continue
                result[logical_id] = value

        if 'hchc' in result and 'hchp' in result:
            result['total_index'] = result['hchc'] + result['hchp']

        return result