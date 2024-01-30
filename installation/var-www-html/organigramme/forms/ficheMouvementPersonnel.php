<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ficheMouvementPersonnel.php
// --
// --	Auteurs :   Samar Abou-Jaoude & JHB
// --
// --	Date :      02/05/2018
// --
// --	Version :   3.1.1
// --
// --   Description :   Fiche de Mouvement de Personnel
// --                   
// --   Appel : {serveur}/forms/ficheMouvementPersonnel.php[?callType:1 (appel par l'organigramme)]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path('../');
require_once('sharedConsts.php');    
session_start();
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Fiche de Mouvement de Personnel</title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <link rel="stylesheet" type="text/css" href="../css/fiches.css" />
        <link rel="stylesheet" type="text/css" href="../css/modal.css" />
        <link rel="stylesheet" href="../css/font-awesome.min.css">
        <script src="../js/modal.js"></script>
        <script src="../js/jquery/jquery-3.2.1.js"></script>
<?php
        
    // Si la session a expiré ou si l'utilisateur n'est pas connecté
    if (!defined("DEBUG_MODE") && 
        (!isset($_SESSION['connected']) || !isset($_COOKIE[COOKIE_USER_MAIL]))){
?>  
        </head>
        <body onload="smhNotificationMessage('info','Fiche de Mouvement de Personnel', 'Vous devez être connecté(e) et disposer d\'une adresse mail\npour remplir une fiche de mouvement de personnel', 'smhCloseTab()');">
        </body>
    </html>
<?php
        exit();
    }

    // Doit-on (re)charger la page ?
    $loadPage = true;
    
    // L'utilisateur est connecté
    $_SESSION['connected'] = 1;
    
    require_once('../PHPMailer/PHPMailerAutoload.php');
    require_once('../PHPMailer/class.phpmailer.php');
    require_once('../logManager.php');

    include("../servicesDirections.php");

    // On teste l'existence de la variable correspondant au premier input
    // Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
    // Dans ce cas on peut commencer l'écriture du mail
    if (isset($_POST['applicationDate'])){
        
        $_SESSION['modified'] = 1;

        // création de l'objet mail
        $mail = new PHPMailer();
        $mail->SMTPOptions = array (
            'ssl' => array (
                'verify_peer' => false,
                'verify_peer_name' => false,
                'allow_self_signed' => true
            )
        );
        
        $mail->isSMTP();
        $mail->SMTPDebug = 0;       // Pas de debug
        $mail->Host = SMTP_HOST;    // Serveur SMTP
        $mail->SMTPAuth  = false;
        $mail->Port = SMTP_PORT;
        $mail->CharSet = "utf-8";   // Encodage en UTF8
        $mail->IsHTML(true);        // Mail au format HTML
        $mail->SetFrom(SMTP_MAIL_FROM_ADDR, SMTP_MAIL_FROM_NAME);
        
        // Destinataires (la liste + l'agent connecté)
        //
        $mail->AddAddress($_COOKIE[COOKIE_USER_MAIL]);
        $destinataires = SMTP_FMP_DEST;
        foreach ($destinataires as $address){
            $mail->AddCC($address);
        }

        $agent = $_POST['prenom'].' '.$_POST['nom'];    // Nom complet de l'agent
        $mail->Subject = 'Fiche de Mouvement de personnel - '.$agent;
        
        // Message au format HTML
        $msg_HTML = '<h2>Fiche de Mouvement de <strong>'.$agent.'</strong></h2>';
                
        // Date d'application
        $value = $_POST['applicationDate'];
        $elements = explode("/", $value);
        $msg_HTML .= "<strong>Date d'application</strong> : ".$elements[1]."/".$elements[0]."/".$elements[2]."<br>";
        $_SESSION['DATE'] = $_POST['applicationDate'];

        // Type de mouvement
        $msg_HTML .= "<strong>Type de mouvement</strong> : ".$_POST['typemvt']."<br>";
        $_SESSION['TYPE-MVT'] = $_POST['typemvt'];
        
        $_SESSION['STATUT'] = $_POST['statut'];
        if (strcmp($_POST['statut'], 'Non-permanent') == 0){
            $value = $_POST['departureDate'];
            $elements = explode("/", $value);
            $msg_HTML .= "<strong>Date départ</strong> : ".$elements[1]."/".$elements[0]."/".$elements[2]."<br>";
            $_SESSION['DEPART'] = $_POST['departureDate'];
        }
        
        if (strcmp($_POST['replaceAgent'], '') != 0){
            $msg_HTML .= "<strong>En remplacement de l'agent</strong> : ".$_POST['replaceAgent']."<br>";
        }
        $_SESSION['REMPLACEMENT'] = $_POST['replaceAgent'];
        
        // Prénom et Nom  
        $msg_HTML .= '<strong>Prénom</strong> : '.$_POST['prenom'].'<br>';
        $_SESSION['FIRST_NAME'] = $_POST['prenom'];

        $msg_HTML .= '<strong>Nom</strong> : '.$_POST['nom'].'<br>';
        $_SESSION['NAME'] = $_POST['nom'];
        
        $msg_HTML .= '<strong>Fonction</strong> : '.$_POST['poste'].'<br>';
        $_SESSION['POSTE'] = $_POST['poste'];
        $msg_HTML .= '<strong>Description</strong> : '.$_POST['description'].'<br>';
        $_SESSION['DESCRIPTION'] = $_POST['description'];
        
        // Direction
        $valeur = DEFAULT_DIRECTION;
        if (isset($_POST['directionName'])){
            $valeur = $_POST['directionName'];
            if (strcmp($valeur,DEFAULT_DIRECTION) != 0){
                $msg_HTML.= '<strong>Direction</strong> : '.$valeur.'<br>';
            }
        }
        $_SESSION['DIRECTION'] = $valeur;
        
        // Le service
        $valeur = DEFAULT_SERVICE;
        if (isset($_POST['service'])){
            $valeur = $_POST['service'];
            if (strcmp($valeur,DEFAULT_SERVICE) != 0){
                $msg_HTML.= '<strong>Service</strong> : '.$valeur.'<br>';
            }
        }
        $_SESSION['SERVICE'] = $valeur;
        
        $msg_HTML .= '<strong>Nom du responsable</strong> : '.$_POST['responsable'].'<br>';
        $_SESSION['RESPONSABLE'] = $_POST['responsable'];
        $msg_HTML .= '<strong>Adresse mail du responsable</strong> : '.$_POST['responsable-mail'].'><br>';
        $_SESSION['RESPONSABLE-MAIL'] = $_POST['responsable-mail'];
        
        // Besoins informatiques et téléphoniques
        $msg_HTML .= '<strong>Poste de travail</strong> : '.$_POST['poste-travail'].'<br>';
        $_SESSION['POSTE-TRAVAIL'] = $_POST['poste-travail'];
        if (strcmp($_POST['poste-travail'], "Non") == 0){
            $msg_HTML .= "<strong>Reprend le poste de</strong> ".$_POST['posteDe'].'<br>';
            $_SESSION['POSTE-DE'] = $_POST['posteDe'];
        }

        $msg_HTML .= '<strong>Téléphone</strong> : '.$_POST['telephone'].'<br>';
        $_SESSION['PHONE'] = $_POST['telephone'];
        
        $msg_HTML .= "<strong>E-mail</strong> : ".$_POST['email'].'<br>';
        $_SESSION['MAIL'] = $_POST['email'];
        
        if (isset($_POST['alias']) && strcmp($_POST['alias'], "") != 0){
            $msg_HTML .= '<strong>Alias</strong> : '.$_POST['alias'].'<br>';
            $_SESSION['ALIAS'] = $_POST['alias'];
        }
        
        if (isset($_POST['logiciels']) && strcmp($_POST['logiciels'], "") != 0){
            $msg_HTML .= "<strong>Logiciels</strong> : ".$_POST['logiciels']."<br>";
            $_SESSION['LOGICIELS'] = $_POST['logiciels'];
        }
        
        if (isset($_POST['remarques']) && strcmp($_POST['remarques'], "") != 0){
            $msg_HTML .= "<strong>Remarques</strong> : ".$_POST['remarques'];
            $_SESSION['REMARQUES'] = $_POST['remarques'];
        }
        $msg_HTML .= "</p>";

        $mail->MsgHTML($msg_HTML);

        // Mes logs ...
        $clientAddr = "FMP";
        if (isset($_SERVER['REMOTE_ADDR'])){
            $clientAddr = $clientAddr." - src:".$_SERVER['REMOTE_ADDR'];
        }
        $logs = new logManager($clientAddr, LOG_FOLDER, LOG_INF, null, null, false);

        // Envoi du mail avec gestion des erreurs
        $envoi = $mail->Send();
        $_SESSION['mail_sent'] = $envoi;
        if($envoi===false) {
            
            $logs->add("Erreur lors de l'envoi de la fiche de mouvement pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);
            
            unset($_SESSION['mail_sent']);
            $_SESSION['mail_error'] = $mail->ErrorInfo;
        }
        else{
            $logs->add("Demande envoyée avec succès pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);

            // Le mail est aussi envoyé à GLPI
            $mail->ClearAllRecipients();
            $destinataires = SMTP_FORMS_DEST;
            foreach ($destinataires as $address){
                $mail->AddAddress($address);
            }

            // Envoi du second mail
            $envoi = $mail->Send();

            if($envoi===false) {
                $logs->add("Erreur lors de l'envoi du second mail pour la fiche de mouvement pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);
            }    
            
            // Le mail est envoyé => pas besoin d'afficher à nouveau le formulaire
            unset($_SESSION['mail_error']);
            $loadPage = false;
        }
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

        <!--    Liens pour le datepicker      -->
        <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
        <script src="../js/jquery/jquery-3.2.1.js"></script>
        <script src="../js/jquery/jquery-ui-1.12.1.js"></script>
        <script type="text/javascript">
            
            // L'utilisateur a choisi une direction dans la liste
            function choixDirection() {
                var liste = document.getElementById("direction");
                var dirOU = liste.value;
                var service = "";
                var opt = liste.options[liste.selectedIndex];
                if (dirOU != "<?php echo DEFAULT_DIRECTION;?>"){
                    service = <?php
                        if (isset($_SESSION['modified'])){
                            echo '"' . $_SESSION['SERVICE'] . '"';
                        }
                        elseif (isset($_COOKIE[COOKIE_USER_SERVICE])) {
                            echo '"' . $_COOKIE[COOKIE_USER_SERVICE] . '"';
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
        </script>
        
        <script type="text/javascript">
            
            /* Combo pour l'agent remplacé */
            $(document).ready(function(){
                $("#replaceAgent").keyup(function(){
                    $.ajax({
                    type: "POST",
                    url: "../<?php echo PAGE_AGENT_SUGGESTION;?>",
                    data:<?php echo "\"".CMD_AGENT."=\"";?>+$(this).val()+<?php echo "\"&".CMD_FUNCTION."=\"";?>+"selectRemplace",
                    beforeSend: function(){
                        $("#replaceAgent").css("background","#FFF");
                    },
                    success: function(data){
                        $("#suggestRemplace").show();
                        $("#suggestRemplace").html(data);
                    }
                    });
                });
            });

            /* Combo pour le nom du responsable */
            $(document).ready(function(){
                $("#responsable").keyup(function(){
                    $.ajax({
                    type: "POST",
                    url: "../<?php echo PAGE_AGENT_SUGGESTION;?>",
                    data:<?php echo "\"".CMD_AGENT."=\"";?>+$(this).val()+<?php echo "\"&".CMD_FUNCTION."=\"";?>+"selectResponsable"+<?php echo "\"&".CMD_ADD_ADDRESS."=1\""?>,
                    beforeSend: function(){
                        $("#responsable").css("background","#FFF");
                    },
                    success: function(data){
                        $("#suggestResponsable").css("overflow-y","visible");
                        $("#suggestResponsable").show();
                        $("#suggestResponsable").html(data);
                    }
                    });
                });
            });

            /* Combo pour le nom de l'agent dont on conserve le poste */
            $(document).ready(function(){
                $("#posteDe").keyup(function(){
                    $.ajax({
                    type: "POST",
                    url: "../<?php echo PAGE_AGENT_SUGGESTION;?>",
                    data:<?php echo "\"".CMD_AGENT."=\"";?>+$(this).val()+<?php echo "\"&".CMD_FUNCTION."=\"";?>+"selectPosteDe",
                    beforeSend: function(){
                        $("#posteDe").css("background","#FFF");
                    },
                    success: function(data){
                        $("#suggestPosteDe").css("overflow-y","visible");
                        $("#suggestPosteDe").show();
                        $("#suggestPosteDe").html(data);
                    }
                    });
                });
            });

            /* L'agent a selectionné un nom dans la liste des agents */
            function selectRemplace(val) {
                $("#replaceAgent").val(val);
                $("#suggestRemplace").hide();
            }
            function selectPosteDe(val) {
                $("#posteDe").val(val);
                $("#suggestPosteDe").hide();
            }
            function selectResponsable(val,addr) {
                $("#responsable").val(val);
                $("#suggestResponsable").hide();
                $("#responsable-mail").val(addr);
            }
        
            /* Affichage/masquage du nom de l'agent remplacé */
            function showReplacedAgent(show){
                var agent = document.getElementById('remplacementBlock');
                if (show == 0){
                    agent.style.display = "none";
                }
                else{
                    agent.style.display = "block";
                }
            }

            /* Affichage/masquage du nom de l'agent dont on récupère le poste */
            function showComputerOwnerName(show){
                var agent = document.getElementById('oldAgentNameBlock');
                if (show == 0){
                    agent.style.display = "none";
                }
                else{
                    agent.style.display = "block";
                }
            }

            /* Activation / désaction d'une date */
            function activateDate(activate){
                var date = document.getElementById('departureDate');
                if (activate == 0){
                    date.setAttribute("disabled", "disabled");
                }
                else{
                    date.removeAttribute("disabled");
                }
            }

            /* Validation du formulaire */
            function validateForm(){
                var date = false;                
                date = checkDates();
                return date;
            }
            
            function checkDates(){ 
                var app_date = document.getElementById("applicationDate").value;
                var dep_date = document.getElementById("departureDate").value;
                if (dep_date !== null && dep_date != ""){
                    //alert("checkDates");
                    app_date = app_date.split("/");
                    dep_date = dep_date.split("/");
                    // Si la date d'application est supérieure à la date de départ
                    // On retourne FAUX
                    if (app_date[2] > dep_date[2]){
                        alert("La date de départ est antérieure à la date d'application");
                        return false;
                    }
                    if (app_date[2] == dep_date[2]){
                        if (app_date[0] > dep_date[0]){
                            alert("La date de départ est antérieure à la date d'application");
                            return false;
                        }
                        else if (app_date[0] == dep_date[0]){
                            if (app_date[1] > dep_date[1]){
                                alert("La date de départ est antérieure à la date d'application");
                                return false;
                            }
                        }
                    }
                }
                return true;
            }
            
            function require_field(id){
                // lorsque l'on coche un radio button lié à un input de type texte, l'input de type texte devient obligatoire
                var obj = document.getElementById(id);
                if (obj){
                    obj.setAttribute("required", "required");
                }
            }
            
            function optional_field(id){
                // lorsque l'on décoche un radio button lié à un input de type texte, l'input de type texte devient optionnel
                var obj = document.getElementById(id);
                if (obj){
                    obj.removeAttribute("required");
                }
            }
            
            // fonction du datepicker
            $( function() {
                $( "#applicationDate" ).datepicker();
            } );
            $( function() {
                $( "#departureDate" ).datepicker();
            } );

            // Chargement de la page
            function loadForm(){
<?php
                if (isset($_SESSION['mail_sent'])){
                    // si le mail a été envoyé
                    unset($_SESSION['mail_sent']);
                
                    // Affichage de la notification
?>
                    smhNotificationMessage('success', 'Fiche de Mouvement', 'La demande a été envoyée avec succès à la DOSI\nVous recevrez une copie de la demande par mail','smhCloseTab()');
<?php
                }else{
                    if (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") != 0){
                        // Retrait des sauts de ligne
                        //$message = $message.replace(/\n/g," ");
                        $sdl = array("\n", "\r");
                        $message = str_replace($sdl," ", $_SESSION['mail_error']);
                        unset($_SESSION['mail_error']);
?>
                        smhNotificationMessage('alert', 'Fiche de Mouvement', 'Une erreur est survenue pendant l\'envoi du message\n\nMessage : "<?php echo $message;?>"');
<?php
                    }
                }
?>
                choixDirection();
            }
            
        </script>
    </head>
    <body id="body" onload="loadForm();">
        <form id="mvt" name="formulaire" method="post" onsubmit="return validateForm();" action="<?php echo FORM_FMP;?>">
            <div class="formContainer sharedBackGround" id="printableContainer">
                <div class="formHeader sharedBackGround">
                    <div class="headerBlock" width="20%"><img src="<?php echo IMAGES_PATH.'/'.IMAGES_CITY_LOGO;?>" width="120" height="120"></div>
                    <div class="headerBlock formTitleText" width="60%" style="text-align: center;">Fiche&nbsp;de&nbsp;Mouvement&nbsp;de&nbsp;Personnel</div>
                    <div class="headerBlock formSmallText" width="20%" style="text-align: right; padding-right: 15px;">
<?php
                    echo "le&nbsp;".date("j/n/Y");
?>
                    </div>
                </div>
                
                <div class="titleLevel1 formLargeText">Mouvement</div>
                <div class="fullLine sharedBackGround sharedBackGround">
                    <label class="formText">Date d'application:</label>
                    <input type="Datetime-local" name="applicationDate" id="applicationDate" placeholder="mm/jj/aaaa" 
                        <?php
                        // on affiche la valeur modifiée si elle existe
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['DATE'] . '"';
                            }
                        ?>
                    required/>
                </div>
                
                <div class="titleLevel2 formText">Type de mouvement</div>
                <div class="columnLeft sharedBackGround">
                    <input type="radio" name="typemvt" id="typeArrivee" value="Arrivée" onClick="showReplacedAgent(1);"
                        <?php
                            if (isset($_SESSION['modified'])){
                                if (strcmp($_SESSION['TYPE-MVT'], "Arrivée") == 0){
                                    echo ' checked ';
                                }
                            }
                            else{
                                echo ' checked ';
                            }
                        ?>
                    required>
                    <label for="typeArrivee">Arrivée</label><br>
                    <input type="radio" name="typemvt" id="typeDepart" value="Départ" onClick="showReplacedAgent(0);"
                    <?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['TYPE-MVT'], "Départ") == 0){
                                echo ' checked ';
                            }
                        }
                    ?>
                    ><label for="typeDepart">Départ</label><br>
                    <input type="radio" name="typemvt" id="typeInterne" value="Mouvement interne" onClick="showReplacedAgent(1);"
                    <?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['TYPE-MVT'], "Mouvement interne") == 0){
                                echo ' checked ';
                            }
                        }
                    ?>
                    ><label for="typeInterne">Mouvement interne</label>
                </div>

                <div id="remplacementBlock" style="display:block;padding-top:0px;">
                    <div class="titleLevel2 formText">En remplacement de</div>                            
                    <div class="columnLeft sharedBackGround">
                        <input type="text" name="replaceAgent" id="replaceAgent" placeholder="Nom de l'agent remplacé" style="padding-top:0px;padding-bottom=0px;margin-bottom:0px;"
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['REMPLACEMENT'])){
                                echo 'value="' . $_SESSION['REMPLACEMENT'] . '"';
                            }
                        ?>
                        />
                        <div id="suggestRemplace" style="position: absolute;width:44.5%"> </div>
                    </div>
                </div>

                <div class="titleLevel2 formText">Statut</div>
                <div class="fullLine sharedBackGround">
                    <input type="radio" name="statut" id="statutPermanent" value="Permanent" onClick="activateDate(0); optional_field('departureDate');" 
                    <?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['STATUT'], "Permanent") == 0){
                                echo ' checked ';
                            }
                        }
                        else{
                            echo ' checked ';
                        }
                    ?>
                    required><label for="statutPermanent">Permanent</label><br>
                    <input type="radio" name="statut" id="statutNonPermanent" value="Non-permanent" onClick="activateDate(1);require_field('departureDate');"
                        <?php
                            if (isset($_SESSION['modified'])){
                                if (strcmp($_SESSION['STATUT'], "Non-permanent") == 0){
                                    echo ' checked ';
                                }
                            }
                        ?>
                    ><label for="statutNonPermanent">Non-permanent - Date de départ :</label> 
                    <input type="date" name="departureDate" id="departureDate" placeholder="mm/jj/aaaa"
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['DEPART'])){
                                echo 'value="' . $_SESSION['DEPART'] . '"';
                            }
                            else{
                                echo ' disabled ';
                            }
                        ?>
                    />
                </div>
                
                <div class="titleLevel1 formLargeText">Informations sur l'agent</div>
                <div class="columnLeft sharedBackGround">
                    <label class="formText">Prénom</label>
                    <input type="text" name="prenom" id="prenom" placeholder="Prénom" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['FIRST_NAME'] . '"';
                            }                                            
                        ?>
                    />
                </div>
                <div class="columnRight sharedBackGround">
                    <label class="formText">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Nom de l'agent" 
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['NAME'] . '"';
                            }                                            
                        ?>
                    required/>
                </div>

                <div class="columnLeft sharedBackGround">
                    <label class="formText">Fonction</label>
                    <input type="text" name="poste" placeholder="Fonction"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['POSTE'] . '"';
                            }
                        ?>
                    />
                </div>

                <div class="columnRight sharedBackGround">
                    <label class="formText">Description du poste</label>
                    <input type="text" name="description" placeholder="Description du poste" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['DESCRIPTION'] .'"';
                            }
                        ?>
                    />                                
                </div>
                    
                <div class="columnLeft sharedBackGround">
                    <label class="formText">Direction</label>
                    <?php
                    $myDirection = "";
                    if (isset($_SESSION['modified']) && isset($_SESSION['DIRECTION'])){
                        $myDirection = $_SESSION['DIRECTION'];
                    }
                    else {
                        $myDirection =  $_COOKIE[COOKIE_USER_DIRECTION];
                    }
                ?>
                    <input type="hidden" name="directionName" id="directionName" value="<?php echo $myDirection;?>"/>
                    <select id="direction" name="direction" onchange="choixDirection()" title="Choisissez votre direction">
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
                    <select id="service" name="service" title="Choisissez votre service">
                    </select>
                </div>
                
                <div class="columnLeft sharedBackGround">
                    <label class="formText">Responsable</label>
                    <input type="text" id="responsable" name="responsable" placeholder="Nom du responsable" style="margin-bottom: 0px;"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['RESPONSABLE'] . '"';
                            }
                        ?>
                    required/>
                    <div id="suggestResponsable" style="position: absolute;width:44.5%;"> </div>
                </div>

                <div class="columnRight sharedBackGround">
                    <label class="formText">Adresse du responsable</label>
                    <input type="email" id="responsable-mail" name="responsable-mail" placeholder="Adresse mail du responsable"
                            <?php
                                if (isset($_SESSION['modified'])){
                                    echo 'value="' . $_SESSION['RESPONSABLE-MAIL'] . '"';
                                }                                            
                            ?>
                    required/>                                
                </div>  
                                
                <div class="titleLevel1 formLargeText">Besoins informatiques et téléphoniques</div>
                <div class="titleLevel2 formText">Poste de travail</div>
                <div class="fullLine sharedBackGround" style="padding-bottom:18px;">
                    <label class="formSmallText">Nouveau poste : </label>
                    <input type="radio" name="poste-travail" id="posteOui" value="Oui" onClick="showComputerOwnerName(0);" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                if (strcmp($_SESSION['POSTE-TRAVAIL'], "Oui") == 0){
                                    echo ' checked ';
                                }
                            }
                            else
                            {
                                echo ' checked ';
                            }
                        ?>
                    ><label for="posteOui">Oui</label>
                    <input type="radio" name="poste-travail" id="posteNon" value="Non" onClick="showComputerOwnerName(1);"
                        <?php
                            if (isset($_SESSION['modified'])){
                                if (strcmp($_SESSION['POSTE-TRAVAIL'], "Non") == 0){
                                    echo ' checked ';
                                }
                            }
                        ?>
                    ><label for="posteNon">Non</label>
                </div>
                <div class="fullLine sharedBackGround" id="oldAgentNameBlock" style="display:none;padding-top:0px;">
                    <div "nameItem" style="float:left;width:180px;padding-top:8px;">
                        <label class="formText" style="margin-left:25px;">Utilise le poste de :</label>
                    </div>
                    <div class="nameCombo" style="float:left;left:182px;">
                        <input type="text" name="posteDe" id="posteDe" placeholder="Nom de l'agent remplacé" style="padding-top:0px;padding-bottom=0px;margin-bottom:0px;width:230px;"
                            <?php
                                if (isset($_SESSION['modified']) && isset($_SESSION['POSTE_DE'])){
                                    echo 'value="' . $_SESSION['POSTE-DE'] . '"';
                                }
                            ?>
                        />
                        <div id="suggestPosteDe" style="position: absolute;width:230px;"> </div>
                    </div>
                </div>

                <div class="titleLevel2 formText">Téléphone</div>
                <div class="fullLine sharedBackGround" style="padding-top:12px;">
                    <label class="formSmallText">Téléphone : </label>
                    <input type="radio" name="telephone" id="TelephoneOui" value="Oui" required
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['PHONE'], "Oui") == 0){
                                echo ' checked ';
                            }
                        }
                        else{
                            echo ' checked '; // Par défaut ...
                        }
                    ?>><label for="TelephoneOui">Oui</label>
                    <input type="radio" name="telephone" id="TelephoneNon" value="Non" 
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['PHONE'], "Non") == 0){
                                echo ' checked ';
                            }
                        }
?>
                ><label for="TelephoneNon">Non</label>
                </div>
                <div class="titleLevel2 formText">Messagerie électronique</div>
                <div class="columnLeft sharedBackGround" style="padding-top:12px;"> 
                    <label class="formText">Adresse principale</label>
                    <input type="email" name="email" placeholder="Mèl de l'agent" 
                            <?php
                                if (isset($_SESSION['modified']) && isset($_SESSION['MAIL'])){
                                    echo 'value="'.$_SESSION['MAIL'].'"';
                                }                                            
                            ?> 
                        required/>
                </div>
                <div class="columnRight sharedBackGround" style="padding-top:12px;">
                    <label class="formText">Autre adresse</label>
                    <input type="email" name="alias" style="float : right" placeholder="Alias" 
                            <?php
                                if (isset($_SESSION['modified']) && isset($_SESSION['ALIAS'])){
                                    echo 'value="'.$_SESSION['ALIAS'].'"';
                                }
                            ?>
                        />
                </div>

                <div class="titleLevel2 formText">Divers</div>
                <div class="fullLine sharedBackGround">
                    <label class="formText" for="logiciels">Logiciels</label>
                    <textarea id="logiciels" class="editMultiLine" name="logiciels" title="Liste des logiciels à installer sur le poste" style="height:150px;">
<?php
                        if (isset($_SESSION['modified']) && isset($_SESSION['LOGICIELS'])){
                            echo $_SESSION['LOGICIELS'];
}?></textarea>
                    <label class="formText" for="remarques">Remarques</label>
                    <textarea id="remarques" class="editMultiLine" name="remarques" title="Informations complémentaires" style="height:150px;">
<?php 
                            if (isset($_SESSION['modified']) && isset($_SESSION['REMARQUES'])){
                                echo $_SESSION['REMARQUES'];
                            }                            
?></textarea>
                </div>                      
            </div>
            
            <div class="formFooter">
                <input type="submit" name="submit-button" value="Envoyer" class="submit-button" title="Envoyer le formulaire à la DOSI"/>
                <button class="close-button-icon" onclick="smhCloseTab();" title="Fermer le formulaire et annuler la demande">Fermer</button>
            </div>
        </form>
    </body>
</html>