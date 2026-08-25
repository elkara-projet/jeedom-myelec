# MyElec — Suivi de consommation électrique

Plugin Jeedom pour le suivi de consommation électrique via compteur Linky (Teleinfo).

---

## Description

MyElec est un plugin Jeedom qui lit les données de votre compteur Linky en temps réel via un modem Teleinfo USB. Il affiche votre consommation électrique de manière claire et lisible, avec des valeurs en unités explicites (W, A, kWh) et des graphiques historiques.

Le plugin fonctionne avec les deux modes Teleinfo :
- **Mode standard** (9600 baud) — trames STX/ETX
- **Mode historique** (1200 baud, 7E1) — lignes CR/LF

Le plugin coexiste pacifiquement avec le plugin Teleinfo existant : il lit le même port série mais crée ses propres historiques et ses propres commandes.

## Fonctionnalités

- **Temps réel** : Puissance (VA/W), courant (A), index HC/HP (kWh), période tarifaire
- **Mode historique** : Détection automatique du mode standard vs historique
- **Conversion Wh → kWh** : Valeurs en kilowattheures pour une meilleure lisibilité
- **Calcul du coût** : Estimation du coût mensuel basée sur vos tarifs HC/HP configurables
- **Jour de facturation mensuel récurrent** (v1.2.0) : jour du mois (1–31) définissable par équipement pour aligner les indicateurs mensuels (Conso mois HC/HP/totale et Cout mois) sur votre relevé fournisseur (ex. du 8 au 7) ; cycle glissant recalculé automatiquement toutes les 15 minutes, report sur le mois précédent si le jour n'est pas encore atteint, gestion des mois courts (29/30/31), aperçu « Fenetre du cycle en cours », bouton « Revenir au mois calendaire »
- **Conversion VA/W** : Puissance active calculée avec cos phi configurable
- **Alertes** : Notification si la puissance dépasse un seuil configurable
- **3 widgets** : Compact (220px), Détaillé (320px), Jauge (160px)
- **Daemon Python** : Lecture série autonome avec reconnexion automatique
- **Heure de Paris** : Fuseau horaire correct (UTC+2)

## Prérequis

- Jeedom v4.4 ou supérieur
- Un compteur Linky (mode standard ou historique)
- Un modem Teleinfo USB (FT232, CP210x, CH340)
- Python 3.7+ avec pyserial

## Installation

### Via le Market Jeedom

1. Cherchez **MyElec** dans le Market
2. Cliquez sur **Installer**
3. Les dépendances Python sont installées automatiquement

### Depuis un zip

1. Copiez le contenu du zip dans `/var/www/html/plugins/myelec/`
2. Ajustez les droits : `chown -R www-data:www-data /var/www/html/plugins/myelec/`
3. Activez le plugin depuis **Plugins → Gestion des plugins**

Voir la [documentation utilisateur](docs/UTILISATEUR.md) pour les détails.

## Configuration

Accédez à la page de configuration via **Plugins → Energie → MyElec → Paramètres**.

| Paramètre | Description | Défaut |
|---|---|---|
| Port série | Chemin du port USB du modem | `/dev/ttyUSB0` |
| Vitesse (baud) | `1200` (historique) ou `9600` (standard) | `1200` |
| Cycle de lecture | Intervalle de lecture (secondes) | `5` |
| Tarif HC | Tarif heures creuses (€/kWh) | `0.0833` |
| Tarif HP | Tarif heures pleines (€/kWh) | `0.1096` |
| Cos phi | Facteur de puissance (VA → W) | `0.95` |

## Commandes du plugin

Le plugin crée automatiquement les commandes suivantes :

| Commande | Unité | Description |
|---|---|---|
| Puissance apparente | VA | Puissance apparente mesurée |
| Puissance active | W | Puissance active (PAPP × cos φ) |
| Courant instantané | A | Courant mesuré |
| Courant max | A | Courant maximal supporté |
| Courant souscrit | A | Courant souscrit |
| Index HC | kWh | Index heures creuses |
| Index HP | kWh | Index heures pleines |
| Période tarifaire | — | HC ou HP |
| Index total | kWh | Total HC + HP |
| Consommation du jour | kWh | Calculée par le daemon |
| Consommation hier | kWh | Calculée par le cron |
| Conso mois HC | kWh | Delta d'index heures creuses sur la fenêtre de calcul |
| Conso mois HP | kWh | Delta d'index heures pleines sur la fenêtre de calcul |
| Conso mois total | kWh | Somme HC + HP sur la fenêtre de calcul |
| Coût mois | EUR | Calculé avec tarifs HC/HP sur la fenêtre de calcul |
| Status daemon | — | État du daemon |
| Dernière mise à jour | — | Horodatage |

> **Fenêtre de calcul** : depuis la v1.2.0, les commandes **Conso mois HC**, **Conso mois HP**, **Conso mois total** et **Coût mois** suivent le **jour de facturation** défini dans l'onglet Equipement s'il est renseigné (cycle glissant du jour choisi au mois suivant, recalculé toutes les 15 minutes) ; sans jour configuré, elles restent calculées sur le mois calendaire courant (comportement inchangé). Voir la [documentation utilisateur](docs/UTILISATEUR.md#jour-de-facturation-mensuel).

Voir la [documentation utilisateur](docs/UTILISATEUR.md) pour les détails complets.

## Développement

### Structure du plugin

```
myelec/
├── plugin_info/           # Métadonnées du plugin
│   ├── info.json          # Déclaration (id, version, cron...)
│   └── install.php        # Hooks d'installation
├── core/
│   ├── class/
│   │   └── myelec.class.php   # eqLogic + cmd (combiné)
│   └── php/
│       ├── myelec.inc.php     # Inclusion des classes
│       └── jeeMyElec.php      # Callback daemon
├── desktop/
│   ├── php/
│   │   └── myelec.php         # Page principale
│   └── js/
│       └── myelec.js          # Handlers UI custom
├── resources/
│   ├── daemon/
│   │   ├── myelec_daemon.py   # Daemon Python
│   │   ├── teleinfo_parser.py # Parser Teleinfo
│   │   ├── jeedom_client.py   # Client HTTP Jeedom
│   │   └── config.py          # Arguments CLI
│   └── dependance/
│       └── install.sh         # Installation pyserial
└── docs/
    └── UTILISATEUR.md         # Documentation utilisateur
```

### Lessons learned

Voir `knowledge/jeedom/README.md` dans la [AI Software Factory](../../knowledge/jeedom/README.md) pour les 33 leçons apprises sur le développement de plugins Jeedom.

## Licence

AGPL-3.0

## Auteur

AI Software Factory