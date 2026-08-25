<?php
if (!isConnect('admin')) {
    throw new Exception('{{401 - Acces non autorise}}');
}
$plugin = plugin::byId('myelec');
sendVarToJS('eqType', $plugin->getId());
$eqLogics = eqLogic::byType($plugin->getId());
?>

<div class="row row-overflow">
    <div class="col-xs-12 eqLogicThumbnailDisplay">
        <legend><i class="fas fa-cog"></i> {{Gestion}}</legend>
        <div class="eqLogicThumbnailContainer">
            <div class="cursor eqLogicAction logoPrimary" data-action="add">
                <i class="fas fa-plus-circle"></i>
                <br>
                <span>{{Ajouter}}</span>
            </div>
            <div class="cursor eqLogicAction logoSecondary" data-action="gotoPluginConf">
                <i class="fas fa-wrench"></i>
                <br>
                <span>{{Configuration}}</span>
            </div>
        </div>
        <legend><i class="fas fa-table"></i> {{Mes equipements}}</legend>
        <?php
        if (count($eqLogics) == 0) {
            echo '<br><div class="text-center" style="font-size:1.2em;font-weight:bold;">{{Aucun equipement MyElec trouve, cliquer sur "Ajouter" pour commencer}}</div>';
        } else {
            echo '<div class="eqLogicThumbnailContainer">';
            foreach ($eqLogics as $eqLogic) {
                $opacity = ($eqLogic->getIsEnable()) ? '' : 'disableCard';
                echo '<div class="eqLogicDisplayCard cursor ' . $opacity . '" data-eqLogic_id="' . $eqLogic->getId() . '">';
                echo '<img src="' . $eqLogic->getImage() . '"/>';
                echo '<br>';
                echo '<span class="name">' . $eqLogic->getHumanName(true, true) . '</span>';
                echo '</div>';
            }
            echo '</div>';
        }
        ?>
    </div>

    <div class="col-xs-12 eqLogic" style="display: none;">
        <div class="input-group pull-right" style="display:inline-flex;">
            <span class="input-group-btn">
                <a class="btn btn-sm btn-default eqLogicAction roundedLeft" data-action="configure"><i class="fas fa-cogs"></i><span class="hidden-xs"> {{Configuration avancee}}</span>
                </a><a class="btn btn-sm btn-default eqLogicAction" data-action="copy"><i class="fas fa-copy"></i><span class="hidden-xs"> {{Dupliquer}}</span>
                </a><a class="btn btn-sm btn-success eqLogicAction" data-action="save"><i class="fas fa-check-circle"></i> {{Sauvegarder}}
                </a><a class="btn btn-sm btn-danger eqLogicAction roundedRight" data-action="remove"><i class="fas fa-minus-circle"></i> {{Supprimer}}
                </a>
            </span>
        </div>
        <ul class="nav nav-tabs" role="tablist">
            <li role="presentation"><a href="#" class="eqLogicAction" data-action="returnToThumbnailDisplay"><i class="fas fa-arrow-circle-left"></i></a></li>
            <li role="presentation" class="active"><a href="#eqlogictab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-tachometer-alt"></i> {{Equipement}}</a></li>
            <li role="presentation"><a href="#commandtab" aria-controls="home" role="tab" data-toggle="tab"><i class="fas fa-list"></i> {{Commandes}}</a></li>
        </ul>
        <div class="tab-content">
            <div role="tabpanel" class="tab-pane active" id="eqlogictab">
                <form class="form-horizontal">
                    <fieldset>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-wrench"></i> {{Parametres generaux}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Nom de l'equipement}}</label>
                                <div class="col-sm-6">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="id" style="display:none;">
                                    <input type="text" class="eqLogicAttr form-control" data-l1key="name" placeholder="{{Nom de l'equipement}}">
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Objet parent}}</label>
                                <div class="col-sm-6">
                                    <select id="sel_object" class="eqLogicAttr form-control" data-l1key="object_id">
                                        <option value="">{{Aucun}}</option>
                                        <?php
                                        $options = '';
                                        foreach ((jeeObject::buildTree(null, false)) as $object) {
                                            $options .= '<option value="' . $object->getId() . '">' . str_repeat('&nbsp;&nbsp;', $object->getConfiguration('parentNumber')) . $object->getName() . '</option>';
                                        }
                                        echo $options;
                                        ?>
                                    </select>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Options}}</label>
                                <div class="col-sm-6">
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isEnable" checked>{{Activer}}</label>
                                    <label class="checkbox-inline"><input type="checkbox" class="eqLogicAttr" data-l1key="isVisible" checked>{{Visible}}</label>
                                </div>
                            </div>
                            <legend><i class="fas fa-calendar-alt"></i> {{Jour de facturation}} <span class="label label-info">{{Nouveau v1.2}}</span></legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label" for="in_billing_day">{{Jour de debut du mois}}</label>
                                <div class="col-sm-6">
                                    <input type="number" id="in_billing_day" class="eqLogicAttr form-control"
                                           data-l1key="configuration" data-l2key="billingDay"
                                           min="1" max="31" step="1" placeholder="{{ex. : 8}}"
                                           aria-describedby="msg_billing_day cycle_preview">
                                    <span class="help-block">{{Entier entre 1 et 31.}}</span>
                                    <span class="help-block text-danger small" id="msg_billing_day" role="alert" style="display:none;"></span>
                                </div>
                            </div>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Fenetre du cycle en cours}}</label>
                                <div class="col-sm-6">
                                    <p id="cycle_preview" class="help-block text-muted" aria-live="polite">{{Aucun jour defini : calcul sur le mois calendaire courant.}}</p>
                                    <p id="cycle_preview_clamp" class="help-block text-warning" style="display:none;"></p>
                                    <span id="tag_billing_state" class="label" style="display:none;"></span>
                                    <button type="button" id="btn_billing_clear" class="btn btn-warning btn-sm" disabled title="{{Aucun jour de facturation configure.}}">
                                        <i class="fas fa-trash-alt"></i> {{Revenir au mois calendaire}}
                                    </button>
                                </div>
                            </div>
                            <div class="form-group">
                                <div class="col-sm-offset-4 col-sm-8">
                                    <div class="alert alert-info small">
                                        <p><strong>{{Comment fonctionne le jour de facturation ?}}</strong></p>
                                        <ul style="padding-left:18px;">
                                            <li>{{Champ vide (comportement par defaut) : les indicateurs mensuels sont calcules sur le mois calendaire courant, exactement comme avant la mise a jour.}}</li>
                                            <li>{{Jour renseigne : les quatre commandes HP mois, HC mois, Conso mois total et Cout mois suivent automatiquement un cycle demarrant ce jour de chaque mois. Aucune autre commande n'est affectee.}}</li>
                                            <li>{{Bascule automatique : au passage du jour defini, le cycle redemarre seul, sans aucune action de votre part (recalcul a chaque passage du cron, toutes les 15 minutes).}}</li>
                                            <li>{{Mois courts : si le jour choisi n'existe pas dans un mois (ex. le 31 en avril), la borne est ramenee au dernier jour de ce mois.}}</li>
                                            <li>{{Exemple fournisseur : avec le jour 8, le cycle court du 8 d'un mois au 7 du mois suivant ; prochain releve le 8 du mois suivant.}}</li>
                                        </ul>
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="col-lg-6">
                            <legend><i class="fas fa-info"></i> {{Informations}}</legend>
                            <div class="form-group">
                                <label class="col-sm-4 control-label">{{Description}}</label>
                                <div class="col-sm-6">
                                    <textarea class="form-control eqLogicAttr autogrow" data-l1key="comment"></textarea>
                                </div>
                            </div>
                        </div>
                    </fieldset>
                </form>
            </div>

            <div role="tabpanel" class="tab-pane" id="commandtab">
                <a class="btn btn-default btn-sm pull-right cmdAction" data-action="add" style="margin-top:5px;"><i class="fas fa-plus-circle"></i> {{Ajouter une commande}}</a>
                <br><br>
                <div class="table-responsive">
                    <table id="table_cmd" class="table table-bordered table-condensed">
                        <thead>
                            <tr>
                                <th class="hidden-xs" style="min-width:50px;width:70px;">ID</th>
                                <th style="min-width:200px;width:350px;">{{Nom}}</th>
                                <th>{{Type}}</th>
                                <th style="min-width:260px;">{{Options}}</th>
                                <th>{{Etat}}</th>
                                <th style="min-width:80px;width:200px;">{{Actions}}</th>
                            </tr>
                        </thead>
                        <tbody>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>
    </div>
</div>

<?php include_file('desktop', 'myelec', 'js', 'myelec'); ?>