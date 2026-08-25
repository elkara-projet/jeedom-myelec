#!/usr/bin/env python3
# -*- coding: utf-8 -*-
"""Client API Jeedom pour le daemon MyElec."""

import json
import logging
import urllib.request


class JeedomClient:
    def __init__(self, api_url, api_key):
        self.api_url = api_url
        self.api_key = api_key
        self.log = logging.getLogger('myelec.jeedom_client')

    def push_values(self, equipment_id, values):
        """Envoie un dict de valeurs {logical_id: value} a Jeedom en un seul appel."""
        data = {}
        for logical_id, value in values.items():
            key = 'myelec::' + str(equipment_id) + '::' + str(logical_id)
            data[key] = value
        return self._send(data)

    def _send(self, data):
        if not self.api_url:
            self.log.error('URL callback non configuree')
            return False
        try:
            sep = '&' if '?' in self.api_url else '?'
            url = self.api_url + sep + 'apikey=' + self.api_key
            payload = json.dumps(data).encode('utf-8')
            req = urllib.request.Request(
                url,
                data=payload,
                headers={'Content-Type': 'application/json'}
            )
            response = urllib.request.urlopen(req, timeout=10)
            response.read()
            return True
        except Exception as e:
            self.log.error('Erreur envoi Jeedom: %s', str(e))
            return False

    def test(self):
        """Teste la connexion au callback Jeedom."""
        return self._send({'test': 'ok'})