<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   arriveeStagiaire.php
// --
// --	Auteurs :   JHB
// --
// --	Date :      26/02/2018
// --
// --	Version :   3.0.3
// --
// --   Description :   Arrivée d'un(e) stagiaire dans un service
// --                   
// --   Appel : {serveur}/forms/arriveeStagiaire.php[?callType:1 (appel par l'organigramme)]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("../");
require_once("sharedConsts.php");    
session_start();
?>
<!DOCTYPE html>
<html>
    <head>
        <title>Arrivée d'un(e) stagiaire dans un service</title>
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
        <body onload="smhNotificationMessage('info','Fiche Stagiaire', 'Vous devez être connecté(e) et disposer d\'une adresse mail\npour remplir une Arrivée d\''un(e) stagiaire', 'smhCloseTab()');">
        </body>
    </html>
<?php
        exit();
    }

    // L'utilisateur est connecté
    $_SESSION['connected'] = 1;
    
    require_once('../PHPMailer/PHPMailerAutoload.php');
    require_once('../PHPMailer/class.phpmailer.php');
    require_once('../logManager.php');

    // On teste l'existence de la variable correspondant au premier input
    // Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
    // Dans ce cas on peut commencer l'écriture du mail
    if (isset($_POST['dateFrom'])){
        
        $_SESSION['modified'] = 1;

        // Création de l'objet mail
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
        if (isset($_COOKIE[COOKIE_USER_MAIL])){
            $mail->AddAddress($_COOKIE[COOKIE_USER_MAIL]);
        }
        $destinataires = SMTP_STAGIAIRES_DEST;
        foreach ($destinataires as $address){
            $mail->AddCC($address);
        }

        $stagiaire = $_POST['prenom'].' '.$_POST['nom'];    // Nom complet du stagaire
        $mail->Subject = "Arrivée d'un(e) stagiaire - ".$stagiaire;
        
        // Message au format HTML
        $msg_HTML = '<h2>Fiche Stagiaire de <strong>'.$stagiaire.'</strong></h2>';

        // Prénom et Nom  
        $msg_HTML .= '<strong>Prénom</strong> : '.$_POST['prenom'].'<br/>';
        $_SESSION['FIRST_NAME'] = $_POST['prenom'];

        $msg_HTML .= '<strong>Nom</strong> : '.$_POST['nom'].'<br/>';
        $_SESSION['NAME'] = $_POST['nom'];
                
        // Date d'arrivée
        $date = $_POST['dateFrom'];
        list($month, $day, $year) = explode('/', $date);
        $msg_HTML .= "<strong>Date d'arrivée</strong> : $day/$month/$year<br/>";
        $_SESSION['DATEFROM'] = $_POST['dateFrom'];

        // Date de départ
        $date = $_POST['dateTo'];
        list($month, $day, $year) = explode('/', $date);
        $msg_HTML .= "<strong>Date de départ</strong> : $day/$month/$year<br/>";
        $_SESSION['DATETO'] = $_POST['dateTo'];
        
        // Responsable        
        $msg_HTML .= '<strong>Responsable</strong> : '.$_POST['responsable'].'<br/>';
        $_SESSION['RESPONSABLE'] = $_POST['responsable'];
        
        // Besoins informatiques et téléphoniques
        $msg_HTML .= '<strong>Poste de travail</strong> : '.$_POST['poste-travail'].'<br/>';
        $_SESSION['POSTE-TRAVAIL'] = $_POST['poste-travail'];
        if (strcmp($_POST['poste-travail'], "Non") == 0 && strlen($_POST['posteDe'])){
            $msg_HTML .= "<strong>Reprend le poste de</strong> ".$_POST['posteDe'].'<br/>';
            $_SESSION['POSTE-DE'] = $_POST['posteDe'];
        }

        // Tel.
        $msg_HTML .= '<strong>Téléphone</strong> : '.$_POST['telephone'].'<br/>';
        $_SESSION['PHONE'] = $_POST['telephone'];
        
        // Mail
        $msg_HTML .= "<strong>E-mail</strong> : ".$_POST['email'].'<br/>';
        $_SESSION['MAIL'] = $_POST['email'];
        
        // Remarques
        if (isset($_POST['remarques']) && strcmp($_POST['remarques'], "") != 0){
            $msg_HTML .= "<strong>Remarques</strong> : ".$_POST['remarques'];
            $_SESSION['REMARQUES'] = $_POST['remarques'];
        }
        $msg_HTML .= "</p>";

        $mail->MsgHTML($msg_HTML);

        // Mes logs ...
        $clientAddr = "Arrivée Stagiaire";
        if (isset($_SERVER['REMOTE_ADDR'])){
            $clientAddr = $clientAddr." - src:".$_SERVER['REMOTE_ADDR'];
        }
        $logs = new logManager($clientAddr, LOG_FOLDER, LOG_INF, null, null, false);

        // Envoi du mail avec gestion des erreurs
        $envoi = $mail->Send();
        $_SESSION['mail_sent'] = $envoi;
        if($envoi===false) {
            $logs->add("Erreur lors de l'envoi de la demande pour $stagiaire par ".$_COOKIE[COOKIE_USER_MAIL]);
            
            unset($_SESSION['mail_sent']);
            $_SESSION['mail_error'] = $mail->ErrorInfo;
        }
        else{
            $logs->add("Demande envoyée avec succès pour $stagiaire par ".$_COOKIE[COOKIE_USER_MAIL]);

            // Le mail est aussi envoyé à GLPI
            $mail->ClearAllRecipients();
            $destinataires = SMTP_FORMS_DEST;
            foreach ($destinataires as $address){
                $mail->AddAddress($address);
            }

            // Envoi du second mail
            $envoi = $mail->Send();

            if($envoi===false) {
                $logs->add("Erreur lors de l'envoi du second mail pour le stagiaire $stagiaire par ".$_COOKIE[COOKIE_USER_MAIL]);
            }    
            
            // Le mail est envoyé => pas besoin d'afficher à nouveau le formulaire
            unset($_SESSION['mail_error']);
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
    ?>

        <!--    Liens pour le datepicker      -->
        <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
        <script src="../js/jquery/jquery-3.2.1.js"></script>
        <script src="../js/jquery/jquery-ui-1.12.1.js"></script>
        
        <script type="text/javascript">
            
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
            function selectPosteDe(val) {
                $("#posteDe").val(val);
                $("#suggestPosteDe").hide();
            }
            function selectResponsable(val,addr) {
                $("#responsable").val(val);
                $("#suggestResponsable").hide();
                $("#responsable-mail").val(addr);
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

            /* Validation du formulaire */
            function validateForm(){
                var toDay = new Date(); /* Date du jour */
                var fDate = document.getElementById("dateFrom").value;
                fDate = fDate.split("/");
                var fromDate = new Date();
                fromDate.setFullYear(Number(fDate[2]), Number(fDate[0]) - 1, Number(fDate[1]));
                
                if (toDay > fromDate){
                    alert("Erreur - Le stage commence après la date du jour courant");
                    return false;
                }

                var tDate = document.getElementById("dateTo").value;
                tDate = tDate.split("/");
                var toDate = new Date(Number(tDate[2]), Number(tDate[0]) - 1, Number(tDate[1]));

                if (fromDate > toDate){
                    alert("Erreur - La date de début de stage doit être antérieure à la date de fin de stage");
                    return false;
                }

                /* Ok */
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
                $( "#dateFrom" ).datepicker();
            } );
            $( function() {
                $( "#dateTo" ).datepicker();
            } );

            // Chargement de la page
            function loadForm(){
<?php
                if (isset($_SESSION['mail_sent'])){
                    // si le mail a été envoyé
                    unset($_SESSION['mail_sent']);
                
                    // Affichage de la notification
?>
                    smhNotificationMessage('success', 'Fiche Stagiaire', 'La demande a été envoyée avec succès à la DOSI\nVous recevrez une copie de la demande par mail','smhCloseTab()');
<?php
                }
                else{
                    if (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") != 0){
                        // Retrait des sauts de ligne
                        $sdl = array("\n", "\r");
                        $message = str_replace($sdl," ", $_SESSION['mail_error']);
                        unset($_SESSION['mail_error']);
?>
                        smhNotificationMessage('alert', 'Fiche Stagiaire', 'Une erreur est survenue pendant l\'envoi du message\n\nMessage : "<?php echo $message;?>"');
<?php
                    }
                }
?>
            }
            
        </script>
    </head>
    <body id="body" onload="loadForm();">
        <form id="mvt" name="formulaire" method="post" onsubmit="return validateForm();" action="<?php echo FORM_ARRIVEE_STAGIAIRE;?>">
            <div class="formContainer sharedBackGround" id="printableContainer">
                <div class="formHeader sharedBackGround">
                    <div class="headerBlock" width="20%"><img src="<?php echo IMAGES_PATH.'/'.IMAGES_CITY_LOGO;?>" width="120" height="120"></div>
                    <div class="headerBlock formTitleText" width="60%" style="text-align: center;">Arrivée&nbsp;d'un(e)&nbsp;stagiaire</div>
                    <div class="headerBlock formSmallText" width="20%" style="text-align: right; padding-right: 15px;">
<?php
                    echo "le&nbsp;".date("j/n/Y");
?>
                    </div>
                </div>
                
                <div class="columnLeft sharedBackGround">
                    <label class="formText">Prénom</label>
                    <input type="text" name="prenom" id="prenom" placeholder="Prénom du stagaire" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['FIRST_NAME'] . '"';
                            }                                            
                        ?>
                    />
                </div>
                <div class="columnRight sharedBackGround">
                    <label class="formText">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Nom du stagiaire" 
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['NAME'] . '"';
                            }                                            
                        ?>
                    required/>
                </div>

                <div class="fullLine sharedBackGround">
                    <label class="formText">Responsable</label>
                    <input type="text" id="responsable" name="responsable" placeholder="Nom complet du responsable" style="margin-bottom: 0px;"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['RESPONSABLE'] . '"';
                            }
                        ?>
                    required/>
                    <div id="suggestResponsable" style="position: absolute;width:44.5%;"> </div>
                </div>
                
                <div class="fullLine sharedBackGround" style="float:left;margin-top:5px;">
                    <label class="formText">Dates</label>
                </div>

                <div class="fullLine sharedBackGround">
                    &nbsp;&nbsp;
                    <label class="formSmallText">Du :</label>
                    <input type="Datetime-local" name="dateFrom" id="dateFrom" placeholder="mm/jj/aaaa" 
                        <?php
                        // on affiche la valeur modifiée si elle existe
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['DATEFROM'] . '"';
                            }
                        ?>
                    required/>
                    &nbsp;&nbsp;
                    <label class="formSmallText">Au :</label>
                    <input type="Datetime-local" name="dateTo" id="dateTo" placeholder="mm/jj/aaaa" 
                        <?php
                        // on affiche la valeur modifiée si elle existe
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['DATETO'] . '"';
                            }
                        ?>
                    required/>
                </div>
                                
                <div class="fullLine sharedBackGround" style="float:left;margin-top:15px;">
                    <label class="formText">Besoins informatiques et téléphoniques</label>
                </div>
                
                <div class="fullLine sharedBackGround" style="float:left;margin-left:45px;">
                    <label class="formSmallText">Nouveau poste : </label>
                    <input type="radio" name="poste-travail" id="posteOui" value="Oui" onClick="showComputerOwnerName(0);" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                if (strcmp($_SESSION['POSTE-TRAVAIL'], "Oui") == 0){
                                    echo ' checked ';
                                }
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
                            else
                            {
                                echo ' checked ';
                            }
                        ?>
                    ><label for="posteNon">Non</label>
                </div>
                <div class="fullLine sharedBackGround" id="oldAgentNameBlock" style="display:block;padding-top:5px;">
                    <div "nameItem" style="float:left;width:150px;padding-top:0px;">
                        <label class="formSmallText" style="float:left;margin-left:25px;margin-top:0px;">Utilise le poste de :</label>
                    </div>
                    <div class="nameCombo" style="float:left;left:150px;padding-top:0px;">
                        <input type="text" name="posteDe" id="posteDe" placeholder="Nom de l'agent remplacé" style="padding-top:0px;padding-bottom=0px;margin-bottom:0px;margin-top:0px;width:280px;"
                            <?php
                                if (isset($_SESSION['modified']) && isset($_SESSION['POSTE_DE'])){
                                    echo 'value="' . $_SESSION['POSTE-DE'] . '"';
                                }
                            ?>
                        />
                        <div id="suggestPosteDe" style="position: absolute;width:280px;"> </div>
                    </div>
                </div>

                <div class="fullLine sharedBackGround" style="padding-top:12px;float:left;margin-left:45px;">
                    <label class="formSmallText"email>Téléphone : </label>
                    <input type="radio" name="telephone" id="TelephoneOui" value="Oui" required
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['PHONE'], "Oui") == 0){
                                echo ' checked ';
                            }
                        }
                    ?>><label for="TelephoneOui">Oui</label>
                    <input type="radio" name="telephone" id="TelephoneNon" value="Non" 
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['PHONE'], "Non") == 0){
                                echo ' checked ';
                            }
                        }
                        else{
                            echo ' checked '; // Par défaut ...
                        }
?>
                ><label for="TelephoneNon">Non</label>
                </div>
                
                <div class="fullLine sharedBackGround" style="padding-top:12px;float:left;margin-left:45px;">
                    <label class="formSmallText">Adresse mail : </label>
                    <input type="radio" name="email" id="EmailOui" value="Oui" required
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['MAIL'], "Oui") == 0){
                                echo ' checked ';
                            }
                        }
                        else{
                            echo ' checked '; // Par défaut ...
                        }
                    ?>><label for="EmailOui">Oui</label>
                    <input type="radio" name="email" id="EmailNon" value="Non" 
<?php
                        if (isset($_SESSION['modified'])){
                            if (strcmp($_SESSION['MAIL'], "Non") == 0){
                                echo ' checked ';
                            }
                        }
?>
                ><label for="EmailNon">Non</label>
                </div>

                <div class="fullLine sharedBackGround">
                    <label class="formText" for="remarques">Remarques</label>
                    <textarea id="remarques" class="editMultiLine" placeholder="Besoins autres ou spécifiques" name="remarques" title="Informations complémentaires" style="height:150px;">
<?php 
                            if (isset($_SESSION['modified'])){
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