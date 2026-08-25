<?php
require_once __DIR__ . '/../../../../core/php/core.inc.php';

class myelec extends eqLogic
{
    const PLUGIN_ID = 'myelec';

    public static $_widgetPossibility = ['custom' => true];

    public static function templateWidget()
    {
        return [
            'info' => [
                'numeric' => [
                    'myelec_tesla' => [
                        'template' => 'myelec_tesla',
                    ],
                    'myelec_gauge' => [
                        'template' => 'myelec_gauge',
                    ],
                    'myelec_donut' => [
                        'template' => 'myelec_donut',
                    ],
                    'myelec_chart' => [
                        'template' => 'myelec_chart',
                    ],
                ],
                'string' => [
                    'myelec_tesla' => [
                        'template' => 'myelec_tesla',
                    ],
                ],
            ],
        ];
    }

    /* ========== Lifecycle ========== */

    public function postSave()
    {
        $this->createCommands();
    }

    public function preSave()
    {
        $day = trim(strval($this->getConfiguration('billingDay', '')));
        if ($day === '') {
            $configs = $this->getConfiguration();
            if (is_array($configs) && array_key_exists('billingDay', $configs)) {
                $this->setConfiguration('billingDay', null);
            }
            $this->cleanupLegacyPeriodKeys();
            return;
        }
        if (preg_match('/^[0-9]+$/', $day) !== 1) {
            throw new Exception("Sauvegarde refusee. Le jour de debut du mois doit etre un nombre entier. Saisissez un nombre entre 1 et 31. Aucune modification n'a ete enregistree.");
        }
        $day = intval($day);
        if ($day < 1 || $day > 31) {
            throw new Exception("Sauvegarde refusee. Le jour de debut du mois doit etre compris entre 1 et 31. Aucune modification n'a ete enregistree.");
        }
        $this->setConfiguration('billingDay', strval($day));
        $this->cleanupLegacyPeriodKeys();
    }

    /**
     * Nettoyage opportuniste des cles legacy v1.1.0 (periodStart / periodEnd),
     * execute uniquement apres une validation reussie : silencieux, sans effet
     * sur le calcul (le moteur ignore ces cles).
     */
    private function cleanupLegacyPeriodKeys()
    {
        $configs = $this->getConfiguration();
        if (!is_array($configs)) {
            return;
        }
        if (array_key_exists('periodStart', $configs) || array_key_exists('periodEnd', $configs)) {
            $this->setConfiguration('periodStart', null);
            $this->setConfiguration('periodEnd', null);
        }
    }

    public function preRemove()
    {
    }

    /* ========== Widget ========== */

    public function toHtml($_version = 'dashboard')
    {
        $replace = $this->preToHtml($_version);
        if (!is_array($replace)) {
            return $replace;
        }
        $_version = jeedom::versionAlias($_version);

        // Substitutions pour le template
        $cmdLogicalIds = [
            'power_w', 'iinst', 'isousc', 'hchc', 'hchp',
            'consommation_jour', 'consommation_hier', 'cout_mois',
            'ptec', 'daemon_status', 'last_update', 'papp',
            'conso_hier_hc', 'conso_hier_hp', 'conso_mois_hc', 'conso_mois_hp',
            'conso_hier_total', 'conso_mois_total',
        ];
        foreach ($cmdLogicalIds as $logicalId) {
            $cmd = $this->getCmd(null, $logicalId);
            if (is_object($cmd)) {
                $val = $cmd->getValue();
                $replace['#' . $logicalId . '#'] = ($val !== null && $val !== '') ? $val : '--';
            } else {
                $replace['#' . $logicalId . '#'] = '--';
            }
        }

        // Calculer la conso du jour HC/HP séparément pour le donut
        $replace['#conso_hc_jour#'] = '--';
        $replace['#conso_hp_jour#'] = '--';
        $cmd_hc = $this->getCmd(null, 'hchc');
        $cmd_hp = $this->getCmd(null, 'hchp');
        if (is_object($cmd_hc) && is_object($cmd_hp)) {
            $today = (new DateTime())->format('Y-m-d');
            $hist_hc = $cmd_hc->getHistory($today . ' 00:00:00', $today . ' 23:59:59');
            $hist_hp = $cmd_hp->getHistory($today . ' 00:00:00', $today . ' 23:59:59');
            if (count($hist_hc) >= 2) {
                $conso_hc = max(0, floatval(end($hist_hc)->getValue()) - floatval($hist_hc[0]->getValue()));
                $replace['#conso_hc_jour#'] = round($conso_hc, 2);
            }
            if (count($hist_hp) >= 2) {
                $conso_hp = max(0, floatval(end($hist_hp)->getValue()) - floatval($hist_hp[0]->getValue()));
                $replace['#conso_hp_jour#'] = round($conso_hp, 2);
            }
        }

        $widgetType = config::byKey('widget_type', self::PLUGIN_ID, 'tesla');
        $templateName = 'myelec_widget_' . $widgetType;
        return $this->postToHtml(
            $_version,
            template_replace($replace, getTemplate('core', $_version, $templateName, __CLASS__))
        );
    }

    /* ========== Commands Creation ========== */

    private function createCommands()
    {
        $definitions = [
            'papp' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Puissance apparente',
                'unite' => 'VA', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'power_w' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Puissance active',
                'unite' => 'W', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'iinst' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Courant instantane',
                'unite' => 'A', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'imax' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Courant max',
                'unite' => 'A', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'isousc' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Courant souscrit',
                'unite' => 'A', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'hchc' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Index HC',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'hchp' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Index HP',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'ptec' => [
                'type' => 'info', 'subType' => 'string',
                'name' => 'Periode tarifaire',
                'unite' => '', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'total_index' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Index total',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'consommation_jour' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Consommation du jour',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'consommation_hier' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Consommation hier',
                'unite' => 'kWh', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'cout_mois' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Cout mois',
                'unite' => 'EUR', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_hier_hc' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso hier HC',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_hier_hp' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso hier HP',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_mois_hc' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso mois HC',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_mois_hp' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso mois HP',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_hier_total' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso hier total',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'conso_mois_total' => [
                'type' => 'info', 'subType' => 'numeric',
                'name' => 'Conso mois total',
                'unite' => 'kWh', 'isHistorized' => 1, 'isVisible' => 1,
            ],
            'daemon_status' => [
                'type' => 'info', 'subType' => 'string',
                'name' => 'Status daemon',
                'unite' => '', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'last_update' => [
                'type' => 'info', 'subType' => 'string',
                'name' => 'Derniere mise a jour',
                'unite' => '', 'isHistorized' => 0, 'isVisible' => 1,
            ],
            'daemon_start' => [
                'type' => 'action', 'subType' => 'other',
                'name' => 'Demarrer daemon', 'isVisible' => 0,
            ],
            'daemon_stop' => [
                'type' => 'action', 'subType' => 'other',
                'name' => 'Arreter daemon', 'isVisible' => 0,
            ],
            'daemon_restart' => [
                'type' => 'action', 'subType' => 'other',
                'name' => 'Redemarrer daemon', 'isVisible' => 0,
            ],
        ];

        foreach ($definitions as $logicalId => $def) {
            $cmd = $this->getCmd(null, $logicalId);
            $isNew = !is_object($cmd);
            if ($isNew) {
                $cmd = new myeleccmd();
                $cmd->setEqLogic_id($this->getId());
                $cmd->setLogicalId($logicalId);
                $cmd->setName($def['name']);
                $cmd->setType($def['type']);
                $cmd->setSubType($def['subType']);
            }
            // Mettre a jour les proprietes meme pour les commandes existantes
            // afin de refléter les corrections (ex: unité Wh → kWh)
            if (isset($def['unite'])) {
                $cmd->setUnite($def['unite']);
            }
            if (isset($def['isHistorized'])) {
                $cmd->setIsHistorized($def['isHistorized']);
            }
            if (isset($def['isVisible'])) {
                $cmd->setIsVisible($def['isVisible']);
            }
            $cmd->save();
        }
    }

    /* ========== Daemon ========== */

    public static function deamon_info()
    {
        $return = [];
        $return['log'] = __CLASS__;
        $return['state'] = 'nok';
        $return['launchable'] = 'nok';
        $return['launchable_message'] = '';

        $pid_file = jeedom::getTmpFolder(self::PLUGIN_ID) . '/myelec.pid';
        if (!is_dir(dirname($pid_file))) {
            @mkdir(dirname($pid_file), 0777, true);
        }
        if (file_exists($pid_file)) {
            $pid = intval(trim(file_get_contents($pid_file)));
            if ($pid > 0 && posix_kill($pid, 0)) {
                $return['state'] = 'ok';
            } else {
                @unlink($pid_file);
            }
        }

        if ($return['state'] !== 'ok') {
            $check = shell_exec('ps aux | grep myelec_daemon | grep -v grep');
            if (!empty(trim($check))) {
                $return['state'] = 'ok';
            }
        }

        $port = config::byKey('port', self::PLUGIN_ID, '/dev/ttyUSB0');
        if (empty($port)) {
            $return['launchable_message'] = 'Port serie non configure';
            return $return;
        }
        if (!file_exists($port)) {
            $return['launchable_message'] = 'Port serie introuvable : ' . $port;
            return $return;
        }

        $return['launchable'] = 'ok';
        return $return;
    }

    public static function deamon_start()
    {
        $deamon_info = self::deamon_info();
        if ($deamon_info['state'] === 'ok') {
            return;
        }
        if ($deamon_info['launchable'] !== 'ok') {
            throw new Exception($deamon_info['launchable_message']);
        }

        $path = realpath(dirname(__FILE__) . '/../../resources/daemon');
        $python = $path . '/venv/bin/python3';
        if (!file_exists($python)) {
            $python = 'python3';
        }
        $cmd = system::getCmdSudo() . ' ' . $python . ' ' . $path . '/myelec_daemon.py';
        $cmd .= ' --loglevel ' . log::convertLogLevel(log::getLogLevel(__CLASS__));
        $cmd .= ' --callback ' . network::getNetworkAccess('internal', 'http:127.0.0.1:port:comp')
            . '/plugins/myelec/core/php/jeeMyElec.php';
        $cmd .= ' --apikey ' . jeedom::getApiKey(self::PLUGIN_ID);
        $cmd .= ' --pid ' . jeedom::getTmpFolder(self::PLUGIN_ID) . '/myelec.pid';
        $cmd .= ' --port ' . config::byKey('port', self::PLUGIN_ID, '/dev/ttyUSB0');
        $cmd .= ' --speed ' . config::byKey('speed', self::PLUGIN_ID, '9600');
        $cmd .= ' --cycle ' . config::byKey('cycle', self::PLUGIN_ID, '5');
        $cmd .= ' --equipment ' . self::getEquipmentId();
        $cmd .= ' --cos_phi ' . config::byKey('cos_phi', self::PLUGIN_ID, '0.95');

        log::add(self::PLUGIN_ID, 'info', 'Lancement du daemon : ' . $cmd);
        exec($cmd . ' >> ' . log::getPathToLog(self::PLUGIN_ID . '_daemon') . ' 2>&1 &');
        sleep(5);

        $deamon_info = self::deamon_info();
        if ($deamon_info['state'] !== 'ok') {
            throw new Exception('Impossible de demarrer le daemon MyElec');
        }
    }

    public static function deamon_stop()
    {
        $pid_file = jeedom::getTmpFolder(self::PLUGIN_ID) . '/myelec.pid';
        if (file_exists($pid_file)) {
            $pid = intval(trim(file_get_contents($pid_file)));
            if ($pid > 0) {
                system::kill($pid);
            }
            @unlink($pid_file);
        }
        shell_exec('pkill -9 -f myelec_daemon 2>/dev/null');
        sleep(1);
    }

    /* ========== Dependencies ========== */

    public static function dependancy_info()
    {
        $return = [];
        $return['log'] = self::PLUGIN_ID . '_dependance';
        $return['progress_file'] = jeedom::getTmpFolder(self::PLUGIN_ID) . '/dependance_progress';
        $return['state'] = 'ok';

        $pip_check = shell_exec('python3 -c "import serial" 2>&1');
        if (!empty($pip_check)) {
            $return['state'] = 'nok';
        }
        return $return;
    }

    public static function dependancy_install()
    {
        $path = realpath(dirname(__FILE__) . '/../../resources/dependance');
        $cmd = system::getCmdSudo() . ' bash ' . $path . '/install.sh';
        log::add(self::PLUGIN_ID, 'info', 'Installation des dependances : ' . $cmd);
        exec($cmd . ' >> ' . log::getPathToLog(self::PLUGIN_ID . '_dependance') . ' 2>&1 &');
    }

    /* ========== Cron ========== */

    /** Seuil max de plausibilité consommation journalière (kWh) */
    const MAX_DAILY_CONSUMPTION_KWH = 100;

    public static function cron()
    {
        $eqLogic = self::getDefaultEqLogic();
        if (!is_object($eqLogic)) {
            return;
        }
        if (!$eqLogic->getIsEnable()) {
            return;
        }

        $now = new DateTime();

        $cmd_total = $eqLogic->getCmd(null, 'total_index');
        $cmd_conso = $eqLogic->getCmd(null, 'consommation_jour');
        if (is_object($cmd_total) && is_object($cmd_conso)) {
            $todayStart = $now->format('Y-m-d') . ' 00:00:00';
            $nowStr = $now->format('Y-m-d H:i:s');
            $history = $cmd_total->getHistory($todayStart, $nowStr);
            if (count($history) >= 2) {
                $firstVal = floatval($history[0]->getValue());
                $lastVal = floatval(end($history)->getValue());
                $conso = max(0, $lastVal - $firstVal);
                if ($conso <= self::MAX_DAILY_CONSUMPTION_KWH) {
                    $cmd_conso->setValue(round($conso, 3))->save();
                    $cmd_conso->event(round($conso, 3));
                } else {
                    log::add(self::PLUGIN_ID, 'warning',
                        'consommation_jour hors plausibilité (' . round($conso, 3)
                        . ' kWh > ' . self::MAX_DAILY_CONSUMPTION_KWH . ' kWh) — mise à jour ignorée'
                    );
                }
            }
        }

        $monthWindow = $eqLogic->getMonthWindow($now);
        $cmd_cout = $eqLogic->getCmd(null, 'cout_mois');
        if (is_object($cmd_cout)) {
            if ($monthWindow['active']) {
                $costData = $eqLogic->getCostData(null, null, $monthWindow['start'], $monthWindow['end']);
            } else {
                $costData = $eqLogic->getCostData(intval($now->format('Y')), intval($now->format('m')));
            }
            $cmd_cout->setValue(round($costData['cost_total'], 3))->save();
            $cmd_cout->event(round($costData['cost_total'], 3));
        }

        $cmd_conso_hier = $eqLogic->getCmd(null, 'consommation_hier');
        if (is_object($cmd_total) && is_object($cmd_conso_hier)) {
            $yesterday = (clone $now)->modify('-1 day');
            $dayStart = $yesterday->format('Y-m-d') . ' 00:00:00';
            $dayEnd = $yesterday->format('Y-m-d') . ' 23:59:59';
            $history = $cmd_total->getHistory($dayStart, $dayEnd);
            if (count($history) >= 2) {
                $firstVal = floatval($history[0]->getValue());
                $lastVal = floatval(end($history)->getValue());
                $conso = max(0, $lastVal - $firstVal);
                if ($conso <= self::MAX_DAILY_CONSUMPTION_KWH) {
                    $cmd_conso_hier->setValue(round($conso, 3))->save();
                    $cmd_conso_hier->event(round($conso, 3));
                } else {
                    log::add(self::PLUGIN_ID, 'warning',
                        'consommation_hier hors plausibilité (' . round($conso, 3)
                        . ' kWh > ' . self::MAX_DAILY_CONSUMPTION_KWH . ' kWh) — valeur aberrante ignorée'
                    );
                }
            } else {
                $cmd_conso_hier->setValue(null)->save();
                log::add(self::PLUGIN_ID, 'info',
                    'consommation_hier réinitialisée : historique insuffisant pour ' . $dayStart
                );
            }
        }

        // --- Conso HC/HP hier ---
        $cmd_hc = $eqLogic->getCmd(null, 'hchc');
        $cmd_hp = $eqLogic->getCmd(null, 'hchp');
        $cmd_conso_hier_hc = $eqLogic->getCmd(null, 'conso_hier_hc');
        $cmd_conso_hier_hp = $eqLogic->getCmd(null, 'conso_hier_hp');
        $val_hier_hc = 0;
        $val_hier_hp = 0;
        if (is_object($cmd_hc) && is_object($cmd_hp)) {
            $yesterday = (clone $now)->modify('-1 day');
            $dayStart = $yesterday->format('Y-m-d') . ' 00:00:00';
            $dayEnd = $yesterday->format('Y-m-d') . ' 23:59:59';
            if (is_object($cmd_conso_hier_hc)) {
                $hist = $cmd_hc->getHistory($dayStart, $dayEnd);
                if (count($hist) >= 2) {
                    $val_hier_hc = max(0, floatval(end($hist)->getValue()) - floatval($hist[0]->getValue()));
                    $cmd_conso_hier_hc->setValue(round($val_hier_hc, 3))->save();
                    $cmd_conso_hier_hc->event(round($val_hier_hc, 3));
                }
            }
            if (is_object($cmd_conso_hier_hp)) {
                $hist = $cmd_hp->getHistory($dayStart, $dayEnd);
                if (count($hist) >= 2) {
                    $val_hier_hp = max(0, floatval(end($hist)->getValue()) - floatval($hist[0]->getValue()));
                    $cmd_conso_hier_hp->setValue(round($val_hier_hp, 3))->save();
                    $cmd_conso_hier_hp->event(round($val_hier_hp, 3));
                }
            }
        }

        // --- Conso HC/HP mois ---
        $cmd_conso_mois_hc = $eqLogic->getCmd(null, 'conso_mois_hc');
        $cmd_conso_mois_hp = $eqLogic->getCmd(null, 'conso_mois_hp');
        $val_mois_hc = 0;
        $val_mois_hp = 0;
        if (is_object($cmd_hc) && is_object($cmd_hp)) {
            if ($monthWindow['active']) {
                $monthStart = $monthWindow['start'];
                $nowStr = $monthWindow['end'];
            } else {
                $monthStart = $now->format('Y-m-01') . ' 00:00:00';
                $nowStr = $now->format('Y-m-d H:i:s');
            }
            if (is_object($cmd_conso_mois_hc)) {
                $hist = $cmd_hc->getHistory($monthStart, $nowStr);
                if (count($hist) >= 2) {
                    $val_mois_hc = max(0, floatval(end($hist)->getValue()) - floatval($hist[0]->getValue()));
                    $cmd_conso_mois_hc->setValue(round($val_mois_hc, 3))->save();
                    $cmd_conso_mois_hc->event(round($val_mois_hc, 3));
                }
            }
            if (is_object($cmd_conso_mois_hp)) {
                $hist = $cmd_hp->getHistory($monthStart, $nowStr);
                if (count($hist) >= 2) {
                    $val_mois_hp = max(0, floatval(end($hist)->getValue()) - floatval($hist[0]->getValue()));
                    $cmd_conso_mois_hp->setValue(round($val_mois_hp, 3))->save();
                    $cmd_conso_mois_hp->event(round($val_mois_hp, 3));
                }
            }
        }

        // --- Conso totaux hier/mois ---
        $cmd_conso_hier_total = $eqLogic->getCmd(null, 'conso_hier_total');
        $cmd_conso_mois_total = $eqLogic->getCmd(null, 'conso_mois_total');
        if (is_object($cmd_conso_hier_total) && ($val_hier_hc > 0 || $val_hier_hp > 0)) {
            $cmd_conso_hier_total->setValue(round($val_hier_hc + $val_hier_hp, 3))->save();
            $cmd_conso_hier_total->event(round($val_hier_hc + $val_hier_hp, 3));
        }
        if (is_object($cmd_conso_mois_total) && ($val_mois_hc > 0 || $val_mois_hp > 0)) {
            $cmd_conso_mois_total->setValue(round($val_mois_hc + $val_mois_hp, 3))->save();
            $cmd_conso_mois_total->event(round($val_mois_hc + $val_mois_hp, 3));
        }
    }

    /**
     * Fenetre glissante du cycle de facturation de l'equipement.
     * billingDay valide (entier 1..31) : fenetre [jour effectif N 00:00:00 ; maintenant],
     * sur le mois courant si le jour N est atteint, sinon sur le mois precedent ;
     * clamp au dernier jour du mois si N n'existe pas (fevrier, mois de 30 jours).
     * billingDay absent/vide/invalide : active=false, chaque appelant rejoue sa branche
     * mois calendaire v1 (fallback strictement inchange).
     */
    private function getMonthWindow(?DateTime $now = null): array
    {
        $result = ['active' => false, 'start' => null, 'end' => null];
        if ($now === null) {
            $now = new DateTime();
        }
        $day = trim(strval($this->getConfiguration('billingDay', '')));
        if ($day === '') {
            return $result;
        }
        if (preg_match('/^[0-9]+$/', $day) !== 1) {
            log::add(self::PLUGIN_ID, 'warning',
                'Jour de facturation invalide (' . str_replace(["\r", "\n"], [' ', ' '], $day) . ') : mois calendaire courant applique'
            );
            return $result;
        }
        $billingDay = intval($day);
        if ($billingDay < 1 || $billingDay > 31) {
            log::add(self::PLUGIN_ID, 'warning',
                'Jour de facturation hors plage (' . str_replace(["\r", "\n"], [' ', ' '], $day) . ') : mois calendaire courant applique'
            );
            return $result;
        }
        $start = self::computeBillingCycleStart($billingDay, $now);
        $result['active'] = true;
        $result['start'] = $start->format('Y-m-d H:i:s');
        $result['end'] = $now->format('Y-m-d H:i:s');
        return $result;
    }

    /**
     * Helper pur (jour de facturation, instant) -> borne de debut du cycle a 00:00:00.
     * Arithmetique annee/mois explicite uniquement (jamais modify('+N months')),
     * clamp du jour effectif sur les mois courts. Miroir obligatoire dans desktop/js/myelec.js :
     * toute modification doit etre repercutee des deux cotes + test d'equivalence QA.
     */
    private static function computeBillingCycleStart(int $billingDay, DateTime $now): DateTime
    {
        $year = intval($now->format('Y'));
        $month = intval($now->format('n'));
        $candidate = self::buildBillingCycleBound($year, $month, $billingDay);
        if ($now->getTimestamp() >= $candidate->getTimestamp()) {
            return $candidate;
        }
        $prevMonth = $month - 1;
        $prevYear = $year;
        if ($prevMonth === 0) {
            $prevMonth = 12;
            $prevYear--;
        }
        return self::buildBillingCycleBound($prevYear, $prevMonth, $billingDay);
    }

    private static function buildBillingCycleBound(int $year, int $month, int $day): DateTime
    {
        $bound = new DateTime();
        $bound->setDate($year, $month, 1)->setTime(0, 0, 0);
        $bound->setDate($year, $month, min($day, intval($bound->format('t'))));
        return $bound;
    }

    /* ========== Helpers ========== */

    public static function getEquipmentId()
    {
        $configured = intval(config::byKey('equipment_id', self::PLUGIN_ID, '0'));
        if ($configured > 0) {
            $eqLogic = self::byId($configured);
            if (is_object($eqLogic)) {
                return $eqLogic->getId();
            }
        }
        $eqLogic = self::getDefaultEqLogic();
        return is_object($eqLogic) ? $eqLogic->getId() : 0;
    }

    public static function getDefaultEqLogic()
    {
        $eqLogics = self::byType(self::PLUGIN_ID, false);
        return isset($eqLogics[0]) ? $eqLogics[0] : null;
    }

    private static function isDateTimeWindowValid($value)
    {
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2}) \d{2}:\d{2}:\d{2}$/', $value, $matches) !== 1) {
            return false;
        }
        return checkdate(intval($matches[2]), intval($matches[3]), intval($matches[1]));
    }

    public function getRealtimeData()
    {
        $data = [];
        $fields = [
            'papp', 'power_w', 'iinst', 'imax', 'isousc',
            'hchc', 'hchp', 'ptec', 'total_index',
            'daemon_status', 'last_update', 'consommation_jour', 'cout_mois',
        ];
        foreach ($fields as $logicalId) {
            $cmd = $this->getCmd(null, $logicalId);
            $data[$logicalId] = is_object($cmd) ? $cmd->getValue() : null;
        }
        return $data;
    }

    public function getHistoryData($start, $end, $granularity = 'hour')
    {
        $cmd_hc = $this->getCmd(null, 'hchc');
        $cmd_hp = $this->getCmd(null, 'hchp');
        if (!is_object($cmd_hc) || !is_object($cmd_hp)) {
            return ['labels' => [], 'hc' => [], 'hp' => [], 'total' => []];
        }

        $hist_hc = $cmd_hc->getHistory($start, $end);
        $hist_hp = $cmd_hp->getHistory($start, $end);

        $buckets_hc = $this->bucketHistory($hist_hc, $start, $end, $granularity);
        $buckets_hp = $this->bucketHistory($hist_hp, $start, $end, $granularity);

        $labels = $hc_vals = $hp_vals = $total_vals = [];

        foreach ($buckets_hc as $label => $values) {
            $labels[] = $label;
            $hc = count($values) >= 2 ? max(0, end($values) - $values[0]) : 0;
            $hp = isset($buckets_hp[$label]) && count($buckets_hp[$label]) >= 2
                ? max(0, end($buckets_hp[$label]) - $buckets_hp[$label][0]) : 0;
            $hc_vals[] = round($hc, 3);
            $hp_vals[] = round($hp, 3);
            $total_vals[] = round($hc + $hp, 3);
        }

        return ['labels' => $labels, 'hc' => $hc_vals, 'hp' => $hp_vals, 'total' => $total_vals];
    }

    private function bucketHistory($history, $start, $end, $granularity)
    {
        $buckets = [];
        $format = $this->getBucketFormat($granularity);
        $current = new DateTime($start);
        $endDate = new DateTime($end);

        while ($current <= $endDate) {
            $buckets[$current->format($format)] = [];
            $current->modify('+1 ' . ($granularity === 'hour' ? 'hour' : ($granularity === 'month' ? 'month' : 'day')));
        }

        foreach ($history as $point) {
            $key = (new DateTime($point->getDatetime()))->format($format);
            if (isset($buckets[$key])) {
                $buckets[$key][] = floatval($point->getValue());
            }
        }
        return $buckets;
    }

    private function getBucketFormat($granularity)
    {
        switch ($granularity) {
            case 'hour': return 'Y-m-d H:00';
            case 'month': return 'Y-m';
            default: return 'Y-m-d';
        }
    }

    public function getHistoryStats($period, $date)
    {
        $ranges = $this->getPeriodRange($period, $date);
        $data = $this->getHistoryData($ranges['start'], $ranges['end'], 'day');

        $total_hc = array_sum($data['hc']);
        $total_hp = array_sum($data['hp']);
        $total = $total_hc + $total_hp;

        return [
            'hc_kwh' => round($total_hc, 3),
            'hp_kwh' => round($total_hp, 3),
            'total_kwh' => round($total, 3),
            'hc_pct' => $total > 0 ? round(($total_hc / $total) * 100, 1) : 0,
            'hp_pct' => $total > 0 ? round(($total_hp / $total) * 100, 1) : 0,
            'history' => $data,
        ];
    }

    public function getCostData($year = null, $month = null, $start = null, $end = null)
    {
        if ($start !== null || $end !== null) {
            $startStr = strval($start);
            $endStr = strval($end);
            if (!self::isDateTimeWindowValid($startStr) || !self::isDateTimeWindowValid($endStr)) {
                throw new Exception('Fenetre de calcul explicite invalide fournie a getCostData');
            }
            $data = $this->getHistoryData($startStr, $endStr, 'day');
        } else {
            $start = sprintf('%04d-%02d-01', $year, $month);
            $end_dt = new DateTime($start);
            $end_dt->modify('+1 month -1 day');
            $end = $end_dt->format('Y-m-d');

            $data = $this->getHistoryData($start . ' 00:00:00', $end . ' 23:59:59', 'day');
        }
        $total_hc = array_sum($data['hc']);
        $total_hp = array_sum($data['hp']);

        $tarif_hc = floatval(config::byKey('tarif_hc', self::PLUGIN_ID, '0.0833'));
        $tarif_hp = floatval(config::byKey('tarif_hp', self::PLUGIN_ID, '0.1096'));

        $cost_hc = $total_hc * $tarif_hc;
        $cost_hp = $total_hp * $tarif_hp;

        return [
            'hc_kwh' => round($total_hc, 3),
            'hp_kwh' => round($total_hp, 3),
            'total_kwh' => round($total_hc + $total_hp, 3),
            'cost_hc' => round($cost_hc, 3),
            'cost_hp' => round($cost_hp, 3),
            'cost_total' => round($cost_hc + $cost_hp, 3),
            'history' => $data,
        ];
    }

    private function getPeriodRange($period, $date)
    {
        $dt = new DateTime($date);
        switch ($period) {
            case 'day':
                return ['start' => $dt->format('Y-m-d') . ' 00:00:00', 'end' => $dt->format('Y-m-d') . ' 23:59:59'];
            case 'week':
                $dt->modify('monday this week');
                $start = $dt->format('Y-m-d') . ' 00:00:00';
                $dt->modify('sunday this week');
                return ['start' => $start, 'end' => $dt->format('Y-m-d') . ' 23:59:59'];
            case 'month':
                $start = $dt->format('Y-m-01') . ' 00:00:00';
                $dt->modify('last day of this month');
                return ['start' => $start, 'end' => $dt->format('Y-m-d') . ' 23:59:59'];
            case 'year':
                return ['start' => $dt->format('Y-01-01') . ' 00:00:00', 'end' => $dt->format('Y-12-31') . ' 23:59:59'];
            default:
                return ['start' => $dt->format('Y-m-d') . ' 00:00:00', 'end' => $dt->format('Y-m-d') . ' 23:59:59'];
        }
    }
}

class myeleccmd extends cmd
{
    public function execute($_options = [])
    {
        $eqLogic = $this->getEqLogic();

        switch ($this->getLogicalId()) {
            case 'daemon_start':
                myelec::deamon_start();
                break;
            case 'daemon_stop':
                myelec::deamon_stop();
                break;
            case 'daemon_restart':
                myelec::deamon_stop();
                sleep(2);
                myelec::deamon_start();
                break;
        }
    }
}