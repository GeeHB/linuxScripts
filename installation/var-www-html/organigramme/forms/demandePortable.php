<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   demandePortable.php
// --
// --	Auteurs :   JHB
// --
// --               E. Koopmans pour la génération des PDF (https://github.com/eKoopmans/html2pdf)
// --
// --	Date :      13/02/2018
// --
// --	Version :   3.0.1
// --
// --   Description :   Formulaire de demande d'un téléphone portable (ou smartPhone)
// --                   
// --   Appel : {serveur}/forms/demandePortable.php[?callType:1 (appel par l'organigramme)]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("../");
require_once("sharedConsts.php");

session_start();
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Demande de Portable</title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <link rel="stylesheet" type="text/css" href="../css/fiches.css" />
        <link rel="stylesheet" type="text/css" href="../css/modal.css" />
        <link rel="stylesheet" href="../css/font-awesome.min.css">
        <script src="../js/modal.js"></script>
        <script src="../js/jquery/jquery-3.2.1.js"></script>
<?php
        
    // Si la session a expiré ou si l'utilisateur n'est pas connecté
    if (!defined("DEBUG_MODE") && !isset($_SESSION['connected'])){
?>  
        </head>
        <body onload="smhNotificationMessage('info','Demande de Portable', 'Vous devez être connecté(e) pour remplir une demande', 'smhCloseTab()');">
        </body>
    </html>
<?php
        exit();
    }

    // Doit-on (re)charger la page ?
    $loadPage = true;
    
    
    include("../servicesDirections.php");

    // On teste l'existence de la variable correspondant au premier input
    // Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
    // Dans ce cas on peut commencer l'écriture du mail
    if (isset($_POST['explication'])){
?>
    <link rel="stylesheet" type="text/css" href="../css/pdfLayout.css" />
<?php
    }
    else{
        // Est ce un appel en provenance de l'organigramme ou un "auto" appel
        $ownCall = true;
    
        if (isset($_POST[CMD_CALLTYPE])){
            $ownCall = false;
        }
        else{
            // juste pour les tests ...
            if (isset($_GET[CMD_CALLTYPE])){
                $ownCall = false;
            }   
        }
    
        if ($ownCall == false){
            // Appel propre de l'organigramme => les données ne sont donc pas modifiées
            if (isset($_SESSION['modified'])){
                unset($_SESSION['modified']);
            }
    
            if (isset($_SESSION['mail_error'])){
                unset($_SESSION['mail_error']);
            }
        }
    }

    $dirList = array();
    
    // Les requêtes LDAP ne sont faites qui si nécessaire
    //
    if ($loadPage){    
        // Liste des directions
        $dirList = _getDirections();
    }
?>
        <script src="../js/jsPDF/jspdf.js"></script>
        <script src="../js/jsPDF/html2canvas.js"></script>
        <script src="../js/jsPDF/html2pdf.js"></script>
        
        <script type="text/javascript">
            // L'utilisateur a choisi une direction dans la liste
            function choixDirection() {
                var liste = document.getElementById("direction");
                var dirOU = liste.value;
                var service = "";
                var opt = liste.options[liste.selectedIndex];
                if (dirOU != "<?php echo DEFAULT_DIRECTION;?>"){
                    service = <?php
                        if (isset($_POST['service'])){
                            echo '"'.$_POST['service'].'"';
                        }
                        elseif (isset($_SESSION['modified'])){
                                echo '"'.$_SESSION['USER_SERVICE'].'"';
                            }
                            elseif (isset($_COOKIE[COOKIE_USER_SERVICE])) {
                                echo '"'.$_COOKIE[COOKIE_USER_SERVICE].'"';
                            }
                            else{
                                echo '""';
                            }
                        
                    ?>;
                    servicesList(dirOU, service);
                }
                else{
                    document.getElementById("service").innerHTML = "<option><?php echo DEFAULT_SERVICE;?></option>";
                }
                
                // on conserve le nom de la direction
                document.getElementById('directionName').value = opt.text;
            }

            // Liste des services
            //       directionDN : DN de la direction à analyser
            //       service (facultatif): Nom du service courant 
            function servicesList(directionDN, service){
                var xhttp = new XMLHttpRequest();
                var params;
                xhttp.open("POST", "<?php echo PAGE_SERVICES_LIST;?>", false);
                xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                params = <?php echo '"'.CMD_OU.'="+directionDN'?>;
                if (service.length > 0){
                    params = params + <?php echo '"&'.CMD_SERVICE.'="+service';?>;
                }
                xhttp.send(params);
                document.getElementById("service").innerHTML = xhttp.responseText;
            }

            // Transformation en pdf
            function toPDF(){
                var element = document.getElementById('printableContainer');
                if (element){
                    html2pdf(
                        element,{
                            margin: 1,
                            filename: 'demandePortable.pdf'
                        });
                  }
            }
        </script>
            
        <script type="text/javascript">
            /* Combos pour le nom des agents */
            $(document).ready(function(){
                $("#fromName").keyup(function(){
                    $.ajax({
                    type: "POST",
                    url: "../<?php echo PAGE_AGENT_SUGGESTION;?>",
                    data:<?php echo "\"".CMD_AGENT."=\"";?>+$(this).val()+<?php echo "\"&".CMD_FUNCTION."=\"";?>+"selectFromName",
                    beforeSend: function(){
                        $("#fromName").css("background","#FFF");
                    },
                    success: function(data){
                        $("#suggestFromName").show();
                        $("#suggestFromName").html(data);
                    }
                    });
                });
            });

            $(document).ready(function(){
                $("#toName").keyup(function(){
                    $.ajax({
                    type: "POST",
                    url: "../<?php echo PAGE_AGENT_SUGGESTION;?>",
                    data:<?php echo "\"".CMD_AGENT."=\"";?>+$(this).val()+<?php echo "\"&".CMD_FUNCTION."=\"";?>+"selectToName",
                    beforeSend: function(){
                        $("#toName").css("background","#FFF");
                    },
                    success: function(data){
                        $("#suggestToName").show();
                        $("#suggestToName").html(data);
                    }
                    });
                });
            });

            /* L'agent a selectionné un nom dans la liste des agents */
            function selectFromName(val) {
                $("#fromName").val(val);
                $("#suggestFromName").hide();
            }

            function selectToName(val) {
                $("#toName").val(val);
                $("#suggestToName").hide();
            }
            
            /* Vérification de la saisie */
            function require_field(id){
                // lorsque l'on coche un radio button lié à un input de type texte, l'input de type texte devient obligatoire
                var obj = document.getElementById(id);
                if (obj){
                    obj.setAttribute("required", "required");
                }
            }

            /* Validation du formulaire */
            function validateForm(){
                /* Le demandeur doit être différent du destinataire */
                var from = document.getElementById("fromName").value;
                var to = document.getElementById("toName").value;
                if (from == to){
                    smhNotificationMessage("alert", "Demande de Portable", "<b>Erreur&nbsp;</b>Le demandeur et le destinataire de la demande doivent être différents");
                    return false;
                }

                /* La direction doit être renseignée */
                if (document.getElementById("direction").value == "<?php echo DEFAULT_DIRECTION;?>"){
                    smhNotificationMessage("alert", "Demande de Portable", "<b>Erreur&nbsp;</b>Vous devez sélectionner une direction");
                    return false;
                }

                /* Le service doit être renseigné */
                if (document.getElementById("service").value == "<?php echo DEFAULT_SERVICE;?>"){
                    smhNotificationMessage("alert", "Demande de Portable", "<b>Erreur&nbsp;</b>Vous devez sélectionner un service");
                    return false;
                }

                /* ok pour la génération du formulaire pdf */
                return true;
            }
            
            /* Chargement de la page */
            function loadForm(){
<?php
                if (isset($_POST['explication'])){
?>
                    smhNotificationMessage('info','Demande de Portable', 'Le formulaire au format PDF est prêt,\nImprimez le, signez le et mettez le dans le circuit de signature','smhCloseNotification();toPDF()');
<?php                    
                }
?>
                /* Mise à jour des services */
                choixDirection();
            }
        </script>
    </head>
    <body id="body" bgcolor="#f2f2f2" onload="loadForm();">
        <form name="formulaire" onsubmit="return validateForm();" method="post" action="<?php echo FORM_DEMANDE_PORTABLE;?>">
            <div class="formContainer sharedBackGround" id="printableContainer">
                <div class="formHeader sharedBackGround">
                    <div class="headerBlock" width="20%"><img src="<?php echo IMAGES_PATH.'/'.IMAGES_CITY_LOGO;?>" width="120" height="120"></div>
                    <div class="headerBlock formTitleText" width="60%" style="text-align: center;">Demande&nbsp;de&nbsp;Téléphone&nbsp;Portable</div>
                    <div class="headerBlock formSmallText" width="20%" style="text-align: right; padding-right: 15px;">
<?php
                        echo "le&nbsp;".date("j/n/Y");
?>
                    </div>
                </div>
                
                <div class="titleLevel1 formLargeText sharedBackGround">Demandeur</div>
                <div class="fullLine sharedBackGround">
                    <input type="text" id="fromName" name="fromName" placeholder="Entrez le nom du demandeur" required
                    <?php
                        if (isset($_POST['fromName'])){
                            echo 'value="'.$_POST['fromName'].'"';
                        }
                        else{
                            echo 'value="'.$_COOKIE[COOKIE_USER_NAME].'"';
                        }
                    ?>
                    />
                    <div id="suggestFromName" style="position: absolute;width:94%"> </div>
                </div>

                <div class="titleLevel1 formLargeText  sharedBackGround">Demande&nbsp;pour&nbsp;...</div>
                <div class="fullLine sharedBackGround">
                    <input type="text" id="toName" name="toName" placeholder="Nom du destinataire" title="Nom de l'agent à qui est destiné le portable" style="padding-top:0px;padding-bottom=0px;margin-bottom:0px;" required
                    <?php
                        if (isset($_POST['toName'])){
                            echo 'value="'.$_POST['toName'].'"';
                        }
                    ?>
                    />
                    <div id="suggestToName" style="position: absolute;width:94%"> </div>
                </div>
                
                <div class="columnLeft sharedBackGround">
                    <label class="formText">Direction</label>
                    <?php
                    $myDirection = "";
                    if (isset($_POST['directionName'])){
                        $myDirection = $_POST['directionName'];
                    }
                    else {
                        $myDirection =  $_COOKIE[COOKIE_USER_DIRECTION];
                    }
                ?>
                    <input type="hidden" name="directionName" id="directionName" value="<?php echo $myDirection;?>"/>
                    <select id="direction" name="direction" onchange="choixDirection()" title="Direction de l'agent">
                <?php
                    // Remplissage de la liste des directions
                    echo "\t\t<option>".DEFAULT_DIRECTION."</option>\n";
                    foreach($dirList as $name=>$dn)
                    {
                        echo "\t\t\t\t\t\t\t<option value=\"".$dn."\"";
                        if ($name == $myDirection){
                            echo " selected ";
                        }
                        echo ">".$name."</option>\n";
                    }
                ?>
                    </select>
                </div>

                <div class="columnRight sharedBackGround">
                    <label class="formText">Service</label>
                    <select id="service" name="service" title="Service de l'agent">
                    </select>
                </div>
            
                <div class="fullLine sharedBackGround">
                    <div class="quarterContainer">
                        <div class="quarter">
                            <label class="formText" style="margin-bottom:5px;">Type de portable : </label></br>
                        </div>
                        <div class="quarter">
                            <input type="radio" name="typeportable" id="Portable" value="Portable"
                                <?php
                                    if (isset($_POST['typeportable'])){
                                        if (strcmp($_POST['typeportable'], "Portable") == 0){
                                            echo ' checked ';
                                        }
                                    }
                                    else{
                                        echo ' checked ';
                                    }
                                ?>
                                required><label for="Portable">Portable</label></br>
                            <input type="radio" name="typeportable" id="SmartPhone" value="SmartPhone"
                            <?php
                                if (isset($_POST['typeportable'])){
                                    if (strcmp($_POST['typeportable'], "SmartPhone") == 0){
                                        echo ' checked ';
                                    }
                                }
                            ?>
                            ><label for="SmartPhone">SmartPhone</label>
                        </div>
                    </div>
                </div>

                <div class="fullLine sharedBackGround">
                    <label class="formText" for="explication">Explication</label>
                    <textarea id="explication" class="editMultiLine" name="explication" style="height:150px;" required>
<?php
                        if (isset($_POST['explication'])){
                            echo $_POST['explication'];
}?></textarea>
                </div>   
<?php
                /* Génération des cadres pour les signatures */
                if (isset($_POST['explication'])){
?>
                <div class="fullLine sharedBackGround">
                    <div class="signatureContainer">
                        <div class="signatureBlock formSmallText">
<?php
                        // On connait l'agent ...
                        if (isset($_POST['fromName'])){
                            $spaces = array(" ", "-");
                            echo str_replace($spaces, "&nbsp;",$_POST['fromName']);
                        }
                        else{
                            echo "Nom&nbsp;du&nbsp;demandeur";
                        }
?>
                        </div>
                        <div class="signatureBlock formSmallText">Directeur(trice)</div>
                        <div class="signatureBlock formSmallText">DGA&nbsp;de&nbsp;secteur</div>
                        <div class="signatureBlock formSmallText" style="border-style: solid;">Directeur&nbsp;Général&nbsp;des&nbsp;Services</div>
                    </div>
                </div>
<?php
                }
?>                   
            </div>
            <div class="formFooter">
<?php
            if (!isset($_POST['explication'])){
?>
                <input type="submit" name="submit-button" value="Créer" class="submit-button" title="Génération du formulaire de demande"/>
<?php
            }
?>
                <button class="close-button-icon" onclick="smhCloseTab();" title="Fermer le formulaire<?php if (!isset($_POST['explication'])){ echo " et annuler la demande";}?>">Fermer</button>
            </div>
        </form>
    </body>
</html>
