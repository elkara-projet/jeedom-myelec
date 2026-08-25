# Changelog — MyElec

Tous les changements notables de ce plugin sont documentés dans ce fichier.

Format basé sur [Keep a Changelog](https://keepachangelog.com/fr/1.0.0/).

---

## [1.2.0] — 2026-08-23

### Added
- **Jour de facturation mensuel récurrent** : saisie d'un unique jour du mois (entier 1..31) par équipement, dans l'onglet Equipement (section « Jour de facturation ») ; les commandes **Conso mois HC**, **Conso mois HP**, **Conso mois total** et **Cout mois** suivent en permanence un cycle glissant [jour effectif N à 00:00 ; maintenant], recalculé automatiquement à chaque exécution du cron (toutes les 15 minutes), sans aucune action utilisateur
- **Report automatique sur le mois précédent** quand le jour choisi n'est pas encore atteint dans le mois courant (ex. jour 25 consulté le 23 → fenêtre démarrant le 25 du mois précédent)
- **Gestion des mois courts (clamp)** : un jour 29/30/31 inexistant est ramené au dernier jour du mois concerné, aux deux bornes du cycle (continuité des cycles garantie, y compris février bissextile)
- **Aperçu « Fenetre du cycle en cours »** : mise à jour dynamique à la saisie, distinction valeur appliquée / simulée / effacement en attente, mention explicite du clamp d'un mois court
- **Bouton « Revenir au mois calendaire »** : effacement du jour avec confirmation ; l'effacement ne prend effet qu'après la sauvegarde
- **Validation à la sauvegarde** : double barrière client + serveur — toute valeur non entière (`abc`, `7,5`, `-5`) ou hors plage 1..31 (`0`, `32`, `99`) est refusée atomiquement (rien n'est enregistré) avec des messages identiques quel que soit le chemin ; normalisation des saisies tolérées (« 08 » → « 8 »)

### Changed
- **BREAKING (assumé)** : la « période de calcul mensuelle personnalisée » (deux dates début/fin, introduite en 1.1.0, jamais publiée en production) est supprimée et remplacée par le jour de facturation mensuel — décision client de remplacement pur, sans coexistence des deux modes ni migration de données
- Les indicateurs mensuels **redémarrent au jour choisi** à chaque cycle : les valeurs du cycle précédent sont remplacées par le nouveau cycle, sans cumul ni fusion (comportement voulu, documenté dans le guide utilisateur)
- Messages de sauvegarde adaptés au nouveau concept (« Jour de facturation enregistre… », « Jour de facturation efface… », message dédié à la sauvegarde sans jour configuré)

### Removed
- **Champs « Debut de periode » / « Fin de periode »** et bouton « Effacer la periode » (remplacés par le champ « Jour de debut du mois » et le bouton « Revenir au mois calendaire »)
- **Clés de configuration `periodStart` / `periodEnd`** : obsolètes — ignorées par le moteur de calcul (aucun effet possible, y compris résiduel) puis nettoyées automatiquement et silencieusement à la première sauvegarde réussie de chaque équipement

### Security
- **Logs** : neutralisation des retours chariot/sauts de ligne (CRLF) dans les messages d'avertissement journalisés lors de la lecture d'une valeur de jour invalide, afin de prévenir toute injection de log (micro-fix v3.1 issu de la revue de code — ANOM-CR3-02)

### Fixed
- **HTTP 500 à la sauvegarde** (hotfix v3.2) : suppression des appels à `eqLogic::removeConfiguration()`, méthode inexistante dans le noyau Jeedom (fatal « Call to undefined method » dès qu'un jour était enregistré ou effacé, y compris au cron) ; remplacés par le pattern noyau `setConfiguration($key, null)` après vérification d'existence — validé empiriquement sur core 4.4 (PHP 8.2)

## [1.1.0] — 2026-08-23

### Corrigé
- **Mode historique** : détection automatique mode standard (STX/ETX) vs historique (lignes CR/LF)
- **Checksum** : désactivé sur FT232 (corruption parité 7E1), validateurs de plages conservés
- **Wh → kWh** : conversion automatique dans le daemon (HCHC, HCHP, index total)
- **Fuseau horaire** : `last_update` affiche l'heure de Paris (UTC+2) au lieu de UTC
- **PTEC trailing dots** : nettoyage des caractères `.` en fin de valeur ("HP.." → "HP")
- **Consommation du jour** : calcul par le daemon (total_index - index au démarrage)
- **Cout mois** : corrigé le calcul (valeurs déjà en kWh, pas de division par 1000)
- **UI** : tous les boutons fonctionnent (Ajouter, Sauvegarder, Supprimer, Retour, Configuration)
- **Bouton retour** : `e.preventDefault()` + `e.stopPropagation()`, sans `data-toggle="tab"`
- **Bouton Configuration** : redirige vers la page plugin au lieu d'ouvrir un dialog vide
- **getDefaultEqLogic()** : utilise `byType($id, false)` pour trouver tout équipement
- **deamon_info()** : fallback `ps aux | grep` pour Docker, gestion PID robuste
- **Cron PHP** : arrondi à 3 décimales pour toutes les valeurs énergétiques
- **Daemon** : gestion PID + instance unique, `pkill` comme fallback
- **Validation serveur de la période** : ordre des contrôles corrigé pour renvoyer le bon message (« dates à renseigner ensemble ») lorsqu'une seule date est fournie via un appel direct à l'API

### Ajouté
- **Mode historique** : support du Linky en mode historique (1200 baud, 7E1)
- **Heure de Paris** : timezone UTC+2 pour `last_update`
- **Consommation du jour** : calculée par le daemon en temps réel
- **Consommation hier** : calculée par le cron PHP
- **Cout mois** : calculé par le cronPHP avec tarifs HC/HP configurables
- **Puissance active** : calculée via cos phi (VA → W)
- **Knowledge base** : 13 nouvelles leçons (21-33) dans la factory
- **Période de calcul mensuelle personnalisée** : saisie d'une date de début et d'une date de fin par équipement (onglet Equipement de la page du plugin), appliquée aux commandes Conso mois HC, Conso mois HP, Conso mois total et Cout mois ; aperçu « Fenetre de calcul effective » ; bouton « Effacer la periode » avec confirmation ; validation à la sauvegarde (dates obligatoirement renseignées ensemble et cohérentes, aucun enregistrement partiel)
- **Comportement par défaut conservé** : sans période configurée, les indicateurs mensuels restent calculés sur le mois calendaire courant (comportement 1.0.0 inchangé)
- **Planification cron `*/15 * * * *`** : le cycle de calcul s'exécute désormais toutes les 15 minutes — première exécution effective du calcul périodique (voir Notes)

### Notes
- **Activation du cron (v1.1.0)** : la planification toutes les 15 minutes est nouvelle ; dès l'installation ou la mise à jour en 1.1.0, les valeurs jour et mois se rafraîchissent automatiquement, même sans période personnalisée configurée (en 1.0.0, ces calculs n'étaient jamais déclenchés).
- Sur des périodes comportant des trous dans l'historique, **Conso mois total** (qui conserve sa dernière valeur faute de données exploitables) et **Cout mois** (recalculé, pouvant passer à 0 €) peuvent diverger.

## [1.0.0] — 2026-08-17

### Fonctionnalités
- **Daemon Python** : Lecture série Teleinfo Linky avec reconnexion automatique
- **Widget compact** (220px) : Puissance actuelle, courant, consommation du jour
- **Widget détaillé** (320px) : 4 métriques en grille + mini graphique 24h (Chart.js)
- **Widget jauge** (160px) : Jauge circulaire courant vs souscrit
- **Dashboard temps réel** : Vue unifiée avec métriques, graphiques et navigation
- **Vues historiques** : Journalière, hebdomadaire, mensuelle et annuelle
- **Calcul de coût** : Estimation mensuelle basée sur tarifs HC/HP configurables
- **Conversion VA/W** : Puissance active calculée avec cos phi configurable
- **Alertes de consommation** : Notification si dépassement de seuil configurable
- **Page de configuration** : Port série, tarifs, alertes, type de widget, état daemon
- **Traductions** : Français (fr_FR) et anglais (en_US)
- **Coexistence** : Compatible avec le plugin Teleinfo existant (lecture seule du port série)
- **Dépendances** : Installation automatique de pyserial via venv
