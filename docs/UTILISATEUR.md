# MyElec — Documentation Utilisateur

Plugin Jeedom pour le suivi de consommation électrique via compteur Linky (Teleinfo).

---

## Table des matières

1. [Description](#description)
2. [Prérequis](#prérequis)
3. [Installation](#installation)
4. [Configuration](#configuration)
5. [Commandes du plugin](#commandes-du-plugin)
6. [Jour de facturation mensuel](#jour-de-facturation-mensuel)
7. [Utilisation](#utilisation)
8. [Dépannage](#dépannage)
9. [FAQ](#faq)

---

## Description

MyElec est un plugin Jeedom qui lit les données de votre compteur Linky en temps réel via un modem Teleinfo USB. Il affiche votre consommation électrique de manière claire et lisible, avec des valeurs en unités explicites (W, A, kWh) et des graphiques historiques.

Le plugin fonctionne avec les deux modes Teleinfo :
- **Mode standard** (9600 baud) — trames STX/ETX
- **Mode historique** (1200 baud, 7E1) — lignes CR/LF

---

## Prérequis

| Composant | Version minimale |
|---|---|
| Jeedom | 4.4+ |
| PHP | 7.4+ |
| Python | 3.7+ |
| Compteur Linky | Mode standard ou historique |
| Modem Teleinfo USB | FT232 / CP210x / CH340 |

### Modem Teleinfo compatible

Le modem doit être connecté en USB et apparaître comme port série :
- **Mode historique** (1200 baud) : généralement `/dev/ttyUSB0`
- **Mode standard** (9600 baud) : peut être `/dev/ttyUSB0` ou `/dev/ttyACM0`

Vérifiez le port avec la commande :
```bash
ls /dev/ttyUSB* /dev/ttyACM*
```

---

## Installation

### Méthode 1 : Via le Market Jeedom

1. Allez dans **Plugins → Market**
2. Cherchez **MyElec**
3. Cliquez sur **Installer**
4. Les dépendances Python (pyserial) sont installées automatiquement
5. Le daemon démarre automatiquement après l'installation

### Méthode 2 : Installation manuelle (zip)

1. Téléchargez le fichier zip de la dernière release
2. Copiez le contenu du zip dans `/var/www/html/plugins/myelec/` sur votre serveur
   ```bash
   unzip myelec-x.x.x.zip -d /var/www/html/plugins/myelec/
   ```
3. Ajustez les droits :
   ```bash
   chown -R www-data:www-data /var/www/html/plugins/myelec/
   ```
4. Allez dans **Plugins → Gestion des plugins**
5. Activez **MyElec**
6. Installez les dépendances depuis la page de configuration

### Méthode 3 : Installation des dépendances manuellement

Si l'installation automatique échoue :
```bash
cd /var/www/html/plugins/myelec/resources/daemon
python3 -m venv venv
./venv/bin/pip install pyserial
```

---

## Configuration

Accédez à la page de configuration via **Plugins → Energie → MyElec → Paramètres**.

### Port série

| Paramètre | Description | Défaut |
|---|---|---|
| Port série | Chemin du port USB du modem | `/dev/ttyUSB0` |
| Vitesse (baud) | `1200` (historique) ou `9600` (standard) | `1200` |
| Cycle de lecture | Intervalle de lecture du port série (secondes) | `5` |

### Tarification

| Paramètre | Description | Défaut |
|---|---|---|
| Tarif HC | Tarif heures creuses (€/kWh) | `0.0833` |
| Tarif HP | Tarif heures pleines (€/kWh) | `0.1096` |
| Cos phi | Facteur de puissance (VA → W) | `0.95` |

### Alertes

| Paramètre | Description | Défaut |
|---|---|---|
| Activer les alertes | Active la surveillance de consommation | Désactivé |
| Seuil alerte (W) | Puissance maximale avant alerte | `6000` |

### Widget

| Paramètre | Description | Défaut |
|---|---|---|
| Type d'affichage | Style du widget dashboard | `Détaillé` |

---

## Commandes du plugin

Le plugin crée automatiquement les commandes suivantes lors de la création de l'équipement.

### Commandes d'information (info)

| Commande | Logical ID | Unité | Historique | Description |
|---|---|---|---|---|
| **Puissance apparente** | `papp` | VA | Oui | Puissance apparente mesurée par le compteur (volt-ampères) |
| **Puissance active** | `power_w` | W | Oui | Puissance active calculée = PAPP × cos φ (watts) |
| **Courant instantané** | `iinst` | A | Oui | Courant instantané mesuré (ampères) |
| **Courant max** | `imax` | A | Non | Courant maximal supporté par le compteur (ampères) |
| **Courant souscrit** | `isousc` | A | Non | Courant souscrit auprès du fournisseur (ampères) |
| **Index HC** | `hchc` | kWh | Oui | Index total heures creuses (kilowattheures) |
| **Index HP** | `hchp` | kWh | Oui | Index total heures pleines (kilowattheures) |
| **Période tarifaire** | `ptec` | — | Non | Période tarifaire en cours : `HC` ou `HP` |
| **Index total** | `total_index` | kWh | Oui | Index total = HCHC + HCHP (kilowattheures) |
| **Consommation du jour** | `consommation_jour` | kWh | Oui | Consommation du jour en cours (calculée par le daemon) |
| **Consommation hier** | `consommation_hier` | kWh | Non | Consommation totale de la veille (calculée par le cron) |
| **Conso mois HC** | `conso_mois_hc` | kWh | Oui | Consommation heures creuses du mois en cours (calculée par le cron) |
| **Conso mois HP** | `conso_mois_hp` | kWh | Oui | Consommation heures pleines du mois en cours (calculée par le cron) |
| **Conso mois total** | `conso_mois_total` | kWh | Oui | Somme HC + HP du mois en cours (calculée par le cron) |
| **Coût mois** | `cout_mois` | EUR | Oui | Coût estimé du mois en cours (calculé par le cron) |
| **Status daemon** | `daemon_status` | — | Non | État du daemon : `running` ou `stopped` |
| **Dernière mise à jour** | `last_update` | — | Non | Date/heure de la dernière réception de données |

> Depuis la v1.2.0, les quatre commandes mensuelles (**Conso mois HC**, **Conso mois HP**, **Conso mois total**, **Coût mois**) suivent votre **jour de facturation** si vous en avez configuré un — voir [Jour de facturation mensuel](#jour-de-facturation-mensuel).

### Commandes d'action

| Commande | Logical ID | Description |
|---|---|---|
| **Démarrer daemon** | `daemon_start` | Démarre le daemon de lecture série |
| **Arrêter daemon** | `daemon_stop` | Arrête le daemon |
| **Redémarrer daemon** | `daemon_restart` | Redémarre le daemon |

---

## Jour de facturation mensuel

Depuis la version 1.2.0, MyElec permet de définir, pour chaque équipement, un **jour de facturation mensuel** : un unique jour du mois (de 1 à 31) auquel démarre votre « mois personnalisé ». Les quatre indicateurs mensuels (**Conso mois HP**, **Conso mois HC**, **Conso mois total** et **Coût mois**) suivent alors en permanence ce cycle glissant, recalculé automatiquement à chaque passage du cron (toutes les 15 minutes), **sans aucune action de votre part**.

> Cette fonctionnalité **remplace** la « période de calcul mensuelle personnalisée » (deux dates début/fin) introduite en 1.1.0 — voir [Migration depuis la 1.1.0](#migration-depuis-la-110).

### À quoi ça sert ?

Par défaut, les indicateurs « mois » sont calculés sur le mois calendaire (du 1er au dernier jour du mois). Or la plupart des fournisseurs d'énergie facturent sur un relevé personnalisé, par exemple **du 8 au 7**. En configurant votre jour de facturation, vos indicateurs mensuels correspondent enfin à votre facture réelle :

- vous suivez votre consommation HC/HP sur le même cycle que votre fournisseur ;
- le coût estimé du mois reflète le montant que vous verrez apparaître sur votre facture ;
- le cycle redémarre seul chaque mois au jour choisi : contrairement à une plage de dates figée, aucune ressaisie n'est jamais nécessaire.

Le jour de facturation ne s'applique qu'à ces quatre commandes. Toutes les autres données (temps réel, consommation du jour et de la veille, index) restent inchangées.

> La configuration est propre à **chaque équipement** : elle se fait dans l'onglet de l'équipement, pas dans la configuration globale du plugin. Les tarifs HC/HP restent ceux de la configuration globale.

### Où saisir le jour ?

1. Allez sur la page du plugin : **Plugins → Energie → MyElec**
2. Ouvrez votre équipement
3. Sélectionnez l'onglet **Equipement**
4. La section **« Jour de facturation »** se trouve sous les paramètres généraux, repérable par son badge *Nouveau v1.2*

### Comment saisir le jour

1. Renseignez le champ **Jour de debut du mois** avec un entier entre 1 et 31 (l'aide sous le champ rappelle « Entier entre 1 et 31. » ; le champ propose « ex. : 8 »)
2. Vérifiez l'aperçu **Fenetre du cycle en cours**, qui montre en temps réel le cycle correspondant à votre saisie
3. Cliquez sur **Sauvegarder**

Après sauvegarde d'un jour valide, le message suivant s'affiche :

> Jour de facturation enregistre. Cycle en cours : du {JJ/MM/AAAA} a aujourd'hui. Les commandes HP mois, HC mois, Conso mois total et Cout mois seront recalculees automatiquement.

La date affichée est la borne de début **effective** du cycle courant : si le jour saisi n'existe pas dans le mois concerné, c'est le dernier jour de ce mois qui est indiqué (voir [Mois courts (clamp)](#mois-courts-clamp)).

Les saisies légèrement mal formatées sont tolérées : « 08 » ou «  8  » sont normalisés et enregistrés comme **8**, sans refus.

### Comment fonctionne le cycle glissant

Avec un jour de facturation **N**, le « mois personnalisé » est une fenêtre glissante qui démarre :

- le **jour N du mois courant à 00:00**, si ce jour est déjà atteint ;
- sinon, le **jour N (effectif) du mois précédent à 00:00**, par report automatique.

La fenêtre s'étend toujours **jusqu'à maintenant** : les indicateurs avancent seuls avec le temps, recalculés à chaque exécution du cron.

**Exemple concret — jour 8 : vos relevés couvrent du 8 au 7 suivant.** Du 8 août à 00:00 jusqu'au 7 septembre inclus, les quatre indicateurs portent sur le cycle démarré le 8 août ; dès le 8 septembre (premier passage du cron après minuit), le cycle redémarre seul sur [8 septembre → …]. C'est exactement le découpage de votre facture fournisseur, sans aucune ressaisie.

**Changement du jour en cours de cycle** : vous pouvez modifier le jour à tout moment. Au prochain cycle de calcul (au plus tard 15 minutes après la sauvegarde), les quatre valeurs sont intégralement recalculées sur la nouvelle fenêtre — elles **remplacent** les anciennes, sans cumul ni fusion. Aucun redémarrage du daemon ni du plugin n'est requis.

### Mois courts (clamp)

Si le jour choisi n'existe pas dans un mois (29, 30 ou 31), la borne est **ramenée au dernier jour de ce mois** :

| Jour choisi | Mois concerné | Borne effective |
|---|---|---|
| 30 | février 2026 (28 jours) | 28/02 |
| 29 | février 2028 (bissextile) | 29/02 (aucun clamp) |
| 29 | février 2027 (28 jours) | 28/02 |
| 31 | avril (30 jours) | 30/04 |

Cette règle s'applique aux **deux bornes** du cycle et garantit un enchaînement continu : un cycle se termine exactement quand le suivant démarre, sans trou ni chevauchement. L'aperçu signale explicitement un clamp par une mention orange, par exemple :

> Le 31 n'existe pas en avril 2026 : borne de debut ramenee au dernier jour de ce mois.

### Aperçu « Fenetre du cycle en cours »

Sous le champ de saisie, l'aperçu reflète en permanence l'état courant :

| Situation | Affichage |
|---|---|
| Jour configuré et enregistré | `Cycle en cours : JJ/MM/AAAA → aujourd'hui.` avec l'étiquette verte `Applique` |
| Saisie modifiée non encore sauvegardée | Même format, recalculé à chaque frappe, avec l'étiquette ambre `Simule - non enregistre` |
| Champ vidé après effacement | `Aucun jour defini : calcul sur le mois calendaire courant.` avec l'étiquette grise `Effacement en attente de sauvegarde` |
| Champ vide (aucun jour jamais configuré) | `Aucun jour defini : calcul sur le mois calendaire courant.` sans étiquette |
| Valeur invalide | `Corrigez la valeur pour visualiser le cycle.` |

L'aperçu est purement **indicatif** : il guide la saisie mais n'alimente jamais directement les valeurs publiées — celles-ci sont toujours calculées par le plugin côté serveur.

### Messages d'erreur à la sauvegarde

Une valeur invalide est refusée et **rien n'est enregistré** : votre dernière configuration valide fait foi. Les messages sont reproduits ci-dessous tels qu'affichés (libellés volontairement sans accents, convention du plugin) :

| Situation | Message affiché |
|---|---|
| Valeur non entière (`abc`, `7,5`, `-5`, `08:30`) | `Sauvegarde refusee. Le jour de debut du mois doit etre un nombre entier. Saisissez un nombre entre 1 et 31. Aucune modification n'a ete enregistree.` |
| Entier hors plage (`0`, `32`, `99`) | `Sauvegarde refusee. Le jour de debut du mois doit etre compris entre 1 et 31. Aucune modification n'a ete enregistree.` |

### Revenir au mois calendaire

Pour désactiver le cycle personnalisé et retrouver le comportement historique :

1. Cliquez sur le bouton **Revenir au mois calendaire** situé sous l'aperçu (il devient actif dès qu'un jour est configuré ; tant que le champ est vide, il affiche au survol « Aucun jour de facturation configure. »)
2. Confirmez dans la boîte de dialogue :

   > Effacer le jour de facturation ?
   > Au prochain cycle de calcul, les commandes HP mois, HC mois, Conso mois total et Cout mois retrouveront le calcul sur le mois calendaire courant.

3. Le champ est vidé et ce message s'affiche :

   > Jour de facturation efface. Les indicateurs mensuels retrouveront le calcul sur le mois calendaire courant au prochain cycle. Vous pouvez sauvegarder pour confirmer.

4. L'effacement ne prend effet qu'après un clic sur **Sauvegarder**. Si vous annulez la confirmation ou quittez sans sauvegarder, rien ne change.

Vous pouvez aussi vider directement le champ **Jour de debut du mois** puis sauvegarder : le résultat est identique. Dans tous les cas, une sauvegarde sans jour configuré confirme le retour au comportement par défaut :

> Configuration enregistree. Aucun jour de facturation : les indicateurs mensuels restent calcules sur le mois calendaire courant (comportement par defaut).

### Comportement par défaut (sans jour configuré)

Sans jour de facturation, les quatre indicateurs mensuels sont calculés sur le **mois calendaire courant**, exactement comme depuis la v1 :

- **Conso mois HC / HP / total** : du premier jour du mois courant à 00:00 jusqu'à aujourd'hui ;
- **Coût mois** : sur le mois calendaire complet.

Mettre à jour MyElec vers la 1.2.0 ne change donc rien chez vous tant que vous ne renseignez pas de jour.

### Important : les valeurs mensuelles redémarrent au jour choisi

C'est le cœur de la fonctionnalité, et un changement de regard par rapport au suivi « mois calendaire » : **à chaque passage du jour N, les quatre indicateurs mensuels redémarrent leur cycle**. Les valeurs du cycle précédent sont remplacées par celles du nouveau cycle (valeurs quasi nulles au premier calcul du jour N), sans cumul ni fusion avec la période écoulée. Exemple : avec le jour 25, votre « Conso mois total » du 26 juillet couvre déjà la période [25 juillet → …] et repart de zéro le 25 août.

De même, changer le jour de facturation en cours de cycle remplace les quatre valeurs (au prochain cycle de calcul) par celles de la nouvelle fenêtre. **Ces redémarrages sont voulus** : ils garantissent que les indicateurs collent en permanence au cycle de facturation de votre fournisseur. Si vous préférez suivre le mois calendaire, laissez simplement le champ vide.

> Après une bascule de cycle, il peut arriver que **Conso mois HC / HP / total** affichent brièvement la dernière valeur du cycle précédent au lieu des nouvelles valeurs quasi nulles : cela se produit quand l'historique compte momentanément moins de deux points exploitables sur le nouveau cycle. Dès que de nouveaux points sont enregistrés (quelques passages du cron selon la densité d'historisation), l'affichage rejoint le nouveau cycle.

### Cas limites utiles à connaître

- **Cycle partiellement couvert par l'historique** (ex. jour de facturation antérieur à l'installation du plugin) : le calcul se fait sur les points disponibles, sans erreur bloquante.
- **Historique troué ou purgé en cours de cycle** :
  - **Conso mois HC / HP / total** conservent leur dernière valeur calculée faute de points exploitables ;
  - **Coût mois** est recalculé et peut baisser : les jours sans données comptent pour 0 €.
  
  **Attention** : ces deux comportements héritent de méthodes de calcul différentes : sur un cycle troué, **Conso mois total et Coût mois peuvent diverger** (l'un conservant son ancienne valeur pendant que l'autre est recalculé). Ne vous étonnez pas d'un total non cohérent avec le coût dans ce cas précis.
- **Jour = 1** : le cycle glissant coïncide avec le mois calendaire et produit les mêmes valeurs que le comportement par défaut.
- **Équipement désactivé** : il n'est plus recalculé, ses valeurs restent figées.

> **Astuce** : si vous venez d'installer MyElec, laissez d'abord l'historique se constituer quelques jours avant de configurer un jour de facturation — les dates trop anciennes n'ont tout simplement pas de données à calculer.

### Migration depuis la 1.1.0

La version 1.2.0 remplace la « période de calcul mensuelle personnalisée » (deux dates début/fin) par le jour de facturation mensuel : **il n'existe plus qu'un seul mécanisme**, sans mode double ni paramètre de choix. Conséquences concrètes :

- les deux champs de dates et le bouton « Effacer la periode » disparaissent de l'onglet Equipement au profit du champ **Jour de debut du mois** et du bouton **Revenir au mois calendaire** ;
- si votre équipement était configuré avec une période, celle-ci est **ignorée** après la mise à jour : les indicateurs mensuels repassent sur le mois calendaire jusqu'à ce que vous définissiez un jour de facturation ;
- les réglages internes hérités (`periodStart`, `periodEnd`) sont **nettoyés automatiquement et silencieusement** à la première sauvegarde réussie de l'équipement — aucune action de votre part, et leur présence éventuelle n'a aucun effet sur les calculs ;
- cette rupture est assumée : la version 1.1.0 n'a jamais été diffusée au-delà de l'environnement de test.

---

## Utilisation

### Dashboard

Le tableau de bord est accessible via **Plugins → Energie → MyElec**.

Il affiche en temps réel :
- **Puissance** actuelle en watts (W)
- **Courant** instantané en ampères (A)
- **Consommation** du jour en kWh
- **Coût** estimé du mois en euros

### Widgets

3 styles de widgets sont disponibles pour votre dashboard Jeedom :

**Widget Détaillé** (320px) :
Affiche 4 métriques en grille (puissance, courant, consommation jour, coût mois).

**Widget Compact** (220px) :
Affiche la puissance actuelle, le courant et la consommation du jour dans un format réduit.

**Widget Jauge** (160px) :
Jauge circulaire du courant instantané par rapport au courant souscrit.

### Codes couleur

- **Bleu** = Heures Creuses (HC)
- **Orange** = Heures Pleines (HP)

---

## Dépannage

| Symptôme | Cause probable | Solution |
|---|---|---|
| Daemon "Arrêté" | Port série inaccessible | Vérifier le branchement USB et `ls /dev/ttyUSB*` |
| Daemon "Arrêté" | Dépendances manquantes | Relancer l'installation des dépendances depuis Configuration |
| Valeurs figées | Daemon en erreur | Redémarrer le daemon depuis Configuration |
| Heure décalée | Timezone incorrecte | Vérifier que le daemon utilise l'heure de Paris (UTC+2) |
| Valeurs aberrantes | Historique melangé Wh/kWh | Purger l'historique des commandes concernées |
| Erreur "Aucun équipement" | Pas d'équipement MyElec | Créer un équipement depuis la page principale |
| Alertes non reçues | Alertes désactivées | Activer les alertes dans Configuration |
| Graphiques vides | Pas encore d'historiques | Attendre que le plugin accumule des données |

### Logs

Consultez les logs du plugin via **Outils → Système → Logs** avec le filtre `myelec`.

Les logs disponibles :
- `myelec` : logs principaux du plugin
- `myelec_daemon` : logs du daemon Python
- `myelec_dependance` : logs d'installation des dépendances

---

## FAQ

### Le daemon ne démarre pas

1. Vérifiez que le port série existe : `ls /dev/ttyUSB*`
2. Vérifiez les dépendances Python : `python3 -c "import serial"`
3. Consultez les logs du daemon

### Les valeurs sont à "--"

Le daemon est probablement arrêté ou le port série n'est pas accessible. Vérifiez l'état du daemon dans la page de configuration.

### Pas de données historiques

Les historiques se remplissent au fur et à mesure. Donnez au plugin quelques heures pour accumuler des données.

### Le plugin conflit avec Teleinfo

MyElec lit le port série en lecture seule et crée ses propres commandes. Les deux plugins fonctionnent en parallèle sans se perturber.

### Comment changer les tarifs HC/HP

Allez dans **Configuration** > section **Tarification** et modifiez les valeurs. Le coût mensuel sera recalculé automatiquement au prochain cycle du cron (toutes les 15 minutes).

### Comment exporter les données

Cette fonctionnalité n'est pas disponible en v1.1.0.

### Quelle est la différence entre mode standard et historique ?

- **Standard** (9600 baud) : le compteur envoie des trames complètes entre STX (0x02) et ETX (0x03)
- **Historique** (1200 baud) : le compteur envoie des lignes individuelles séparées par CR/LF

Le mode est détecté automatiquement par le daemon.

---

## Licence

AGPL-3.0 — Voir le fichier LICENSE pour les détails.

## Auteur

AI Software Factory