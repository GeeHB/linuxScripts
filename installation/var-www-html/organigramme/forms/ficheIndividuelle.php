<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ficheIndividuelle.php
// --
// --	Auteurs :   Samar Abou-Jaoude & JHB
// --
// --	Date :      26/02/2018
// --
// --	Version :   3.0.3
// --
// --   Description :   Affichage des informations sur l'agent courant
// --                   L'utilisateur a la possiblité de modifier certaines valeurs et de les envoyer par mail
// --
// --   Appel : {serveur}/forms/ficheIndividuelle.php[?callType:1 (appel par l'organigramme)]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("../");
require_once("sharedConsts.php");
session_start();
?>

<!DOCTYPE html>
<html>
    <head>
        <title>Fiche individuelle</title>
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
    <body onload="smhNotificationMessage('info','Fiche Individuelle', 'Vous devez être connecté(e) et disposer d\'une adresse mail\npour modifier votre fiche individuelle', 'smhCloseTab()');">
    </body>
</html>
<?php
    exit();
}

include("../servicesDirections.php");
    
// Doit-on (re)charger la page ?
$loadPage = true;

// On reconnait l'utilisateur en tant que connecté
$_SESSION['connected'] = 1;

// récupération des dépendances
require_once('../PHPMailer/PHPMailerAutoload.php');
require_once('../PHPMailer/class.phpmailer.php');
require_once('../logManager.php');

// On teste l'existence de la variable correspondant au premier input
// Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
// Dans ce cas on peut commencer l'écriture du mail
if (isset($_POST['nom'])){

    $_SESSION['modified'] = 1;
    
    // Création d'un objet mail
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
    $mail->AddAddress($_POST['email'], $_POST['nom-complet']);
    $destinataires = SMTP_FI_DEST;
    foreach ($destinataires as $address){
        $mail->AddCC($address);
    }
    
    // Objet du mail
    $agent = $_POST['nom-complet']; // L'ancien nom (si prénom ou nom a changé)
    $mail->Subject = 'Correction de la fiche individuelle de ' .$agent;
    
    // Message au format HTML
    $msg_HTML = '<h2>Fiche Individuelle de <strong>'.$agent.'</strong></h2>';
        
    // Les prénom et nom de l'agent
    $msg_HTML.= '<strong>Prénom</strong> : '.$_POST['prenom'].'<br/>';
    $_SESSION['USER_FIRSTNAME'] = $_POST['prenom'];
    
    $msg_HTML.= '<strong>Nom</strong> : '.$_POST['nom'].'<br/>';
    $_SESSION['USER_SURNAME'] = $_POST['nom'];

    // Titre & description
    if (isset($_POST['titre']) && strcmp($_POST['titre'], "") != 0){
        $msg_HTML.= '<strong>Titre</strong> : '.$_POST['titre'].'<br/>';
        $_SESSION['USER_TITLE'] = $_POST['titre'];
    }
    if (isset($_POST['description']) && strcmp($_POST['description'], "") != 0){
        $msg_HTML.= '<strong>Description</strong> : '.$_POST['description'].'<br/>';
        $_SESSION['USER_DESCRIPTION'] = $_POST['description'];
    }

    // Direction
    $valeur = DEFAULT_DIRECTION;
    if (isset($_POST['directionName'])){
        $valeur = $_POST['directionName'];
        if (strcmp($valeur,DEFAULT_DIRECTION) != 0){
            $msg_HTML.= '<strong>Direction</strong> : '.$valeur.'<br/>';
        }
    }
    $_SESSION['USER_DIRECTION'] = $valeur;
    
    // Service
    $valeur = DEFAULT_SERVICE;
    if (isset($_POST['service'])){
        $valeur = $_POST['service'];
        if (strcmp($valeur,DEFAULT_SERVICE) != 0){
            $msg_HTML.= '<strong>Service</strong> : '.$valeur.'<br/>';
        }
    }
    $_SESSION['USER_SERVICE'] = $valeur;

    // Nom du responsable
    $valeur = DEFAULT_MANAGER;
    if (isset($_POST['responsable'])){
        $valeur = $_POST['responsable'];
        if (strcmp($valeur, DEFAULT_MANAGER) != 0){
            $msg_HTML.= '<strong>Responsable</strong> : '.$valeur.'<br/>';
        }
    }
    $_SESSION['MANAGER_NAME'] = $valeur;

    // Tel & fax
    if (isset($_POST['telephone']) && strcmp($_POST['telephone'], "") != 0){
        $msg_HTML.= '<strong>Tel</strong> : '.$_POST['telephone'].'<br/>';
        $_SESSION['USER_PHONE'] = $_POST['telephone'];
    }
    if (isset($_POST['fax']) && strcmp($_POST['fax'], "") != 0){
        $msg_HTML.= '<strong>Fax</strong> : '.$_POST['fax'].'<br/>';
        $_SESSION['USER_FAX'] = $_POST['fax'];
    }
    
    // email
    $msg_HTML.= '<strong>Adresse email</strong> : ' . $_POST['email'] . '<br/>';
    $_SESSION['USER_MAIL'] = $_POST['email'];    
    
    // Remarques
    if (isset($_POST['remarques']) && strcmp($_POST['remarques'], "") != 0){
        $msg_HTML.= '<strong>Remarques</strong> : '.$_POST['remarques'].'<br/>';
        $_SESSION['USER_REMARQUES'] = $_POST['remarques'];
    }

    $msg_HTML.= '</div>';
    
    // Enregistrement du message au format HTML
    $mail->MsgHTML($msg_HTML);

    // Mes logs ...
    $clientAddr = "FI";
    if (isset($_SERVER['REMOTE_ADDR'])){
        $clientAddr = $clientAddr." - src:".$_SERVER['REMOTE_ADDR'];
    }
    $logs = new logManager($clientAddr, LOG_FOLDER, LOG_INF, null, null, false);
    
    // pas d'erreur ...
    $erreur = "";
    
    // si une pièce jointe
    if (isset($_FILES['image']['name']) && strcmp($_FILES['image']['name'], "") != 0){
        // On traite l'envoi de la photo pour l'ajouter ensuite en pièce jointe
        $maxsize = 1000000;
        // liste des extensions valides
        $extensions_valides = array('jpg', 'jpeg', 'gif', 'png' );
        // test sur la taille de l'image
        if ($_FILES['image']['size'] > $maxsize){
            $erreur.= "Le fichier est trop gros. La taille maximale autorisée est 1Mo ";
        }
        // test sur l'extension du fichier
        // si le fichier n'a pas la bonne extension, le mail n'est pas envoyé et l'utilisateur est redirigé vers le formulaire
        $extension_upload = strtolower(substr(strrchr($_FILES['image']['name'], '.'), 1));
        if (!(in_array($extension_upload, $extensions_valides))){
            $erreur.= "L'extension de la pièce jointe incorrecte. Les extensions autorisées sont les suivantes : .gif, .jpeg, .jpg, .png ";
        }
        // Si on a un erreur autre que celles listées ci-dessus
        if ($_FILES['image']['error'] > 0){
            $erreur.= "Erreur lors du transfert de la photo ";
        }
        // Si le message d'erreur est resté vide
        if (strcmp($erreur, "") == 0){
            $mail->AddAttachment($_FILES['image']['tmp_name'], $_FILES['image']['name']);
            $_SESSION['USER_PHOTO'] = $_FILES['image']['name'];
            $msg_HTML.= '<strong>Photo</strong> : fichier joint<br/>';
        }
        // Mail non-envoyé
        else{
            $logs->add("Erreur de PJ pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);
            unset($_SESSION['mail_sent']);
            echo '<script type="text/javascript">alert("' . $erreur . '");</script>';
        }
        // Sauvegarde du message d'erreur de la PJ dans une variable de session
        $_SESSION['PJ_error'] = $erreur;
    }
        
    if (strcmp($erreur, "") == 0){
        // Envoi du mail avec gestion des erreurs
        $envoi = $mail->Send();
        $_SESSION['mail_sent'] = $envoi;
        if(!$envoi) {
            
            $logs->add("Erreur lors de l'envoi de la demande pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);
            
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
                $logs->add("Erreur lors de l'envoi du second mail pour la demande pour $agent par ".$_COOKIE[COOKIE_USER_MAIL]);
            }    
            
            // Le mail est envoyé => pas besoin d'afficher à nouveau le formulaire
            $loadPage = false;
        }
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

        if (isset($_SESSION['PJ_error'])){
            unset($_SESSION['PJ_error']);
        }
    }
}

$managers = array();
$dirList = array();

// Les requêtes LDAP ne sont faites qui si nécessaire
//
if ($loadPage){
    //
    // Liste des managers
    //
    $retList = array();

    // Récupération des DN de tous les managers "actifs"
    //
    $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    

    if ($dataServer->connect()){           
        // Recherche des prénoms et noms des managers ...
        $filter="(&(objectClass=person)(smhStatus=*)(sn=*)(givenName=*))";
        $attributes = array("sn","givenName","smhStatus");
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
        $datas = $dataServer->getEntries($searchRes);
        for($index=0; $index<$datas["count"]; $index++){
            // Un manager ?
            if ($datas[$index]["smhstatus"][0]&AGENT_STATUS_MANAGER){
                // [nom en majuscules maj]  => {[prénom], [nom]}
                $managers[strtoupper($datas[$index]["sn"][0])] = array($datas[$index]["givenname"][0], $datas[$index]["sn"][0]);
            }
        }

        // Classement alphabétique sur la base du nom (en majuscules)
        ksort($managers);
    }

    // Liste des directions
    $dirList = _getDirections();
}
?>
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
                            echo '"' . $_SESSION['USER_SERVICE'] . '"';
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
            
            // Appelé lors du chargement du formulaire
            //  permet d'afficher les messages d'erreurs et de status
            //
            function loadForm(){
            <?php
                if (isset($_SESSION['mail_sent'])){
                    // si le mail a été envoyé
                    unset($_SESSION['mail_sent']);
?>
                    smhNotificationMessage('success', 'Fiche Individuelle', 'La demande de modification a été envoyée avec succès à la DOSI\nVous recevrez une copie de la demande par mail','smhCloseTab()');
<?php
                }else{
                    if (isset($_SESSION['PJ_error']) && strcmp($_SESSION['PJ_error'], "") != 0){
                        unset($_SESSION['PJ_error']);
?>
                        smhNotificationMessage('alert', 'Fiche Individuelle', 'Erreur avec les pieces jointes.\nLe message n\'a pu être envoyé');
<?php                    
                    }else{
                        if (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") != 0){
                            // Retrait des sauts de ligne
                            //$message = $message.replace(/\n/g," ");
                            $sdl = array("\n", "\r");
                            $message = str_replace($sdl," ", $_SESSION['mail_error']);
                            unset($_SESSION['mail_error']);
    ?>
                            smhNotificationMessage('alert', 'Fiche Individuelle', 'Une erreur est survenue pendant l\'envoi du message\n\nMessage : "<?php echo $message;?>"');
    <?php
                        }
                    }

                }
?>
                choixDirection();
            }

            /* Validation du formulaire */
            function validateForm(){
                
            }
        </script>
    </head>


    <body class="container-fluid"  bgcolor="#f2f2f2" id="body" onload="loadForm();">
        
<!--    Faire une copie des cookies existants et les modifier en fonction des inputs de l'utilisateur
        Si une erreur survient avant l'envoi du formulaire, la page est rechargée avec les nouvelles valeurs des cookies -->
        
        <form id="ficheProfil" name="formulaire" method="post" onsubmit="return validateForm();" action="<?php echo FORM_FICHE_INDIVIDUELLE;?>" enctype="multipart/form-data">
            <div class="formContainer sharedBackGround">
                <div class="formHeader sharedBackGround">
                    <div class="headerBlock" width="20%"><img src="<?php echo IMAGES_PATH.'/'.IMAGES_CITY_LOGO;?>" width="120" height="120"></div>
                    <div class="headerBlock formTitleText" width="60%" style="text-align: center;">Fiche&nbsp;Individuelle</div>
                    <div class="headerBlock formSmallText" width="20%" style="text-align: right; padding-right: 15px;">
    <?php
                    echo "le&nbsp;".date("j/n/Y");
    ?>
                    </div>
                </div>
                
                <div class="fullLine sharedBackGround" style="padding-bottom:12px;">
    <?php
                    if (isset($_COOKIE[COOKIE_USER_PHOTO]) && strlen($_COOKIE[COOKIE_USER_PHOTO])>0){
                        echo '<div class="chip">';
                        echo ' <img src="'.PHOTOS_PATH.'/'.$_COOKIE[COOKIE_USER_PHOTO].'"';
                    }
                    else{
                        echo '<div class="chip-nophoto">';
                        echo ' <img src="'.PHOTOS_PATH.'/'.PHOTOS_DEFAULT.'"';
                    }
                    
                    echo ' width="96" height="96">';
    ?>
                        <b><?php echo $_COOKIE[COOKIE_USER_NAME];?></b>
                    </div>
                    <input type="hidden" name="MAX_FILE_SIZE" value="12345" />
                    Photo&nbsp;:&nbsp;<input type="file" name="image" id="image"/>
                    <input type="hidden" name="nom-complet" value="<?php echo $_COOKIE[COOKIE_USER_NAME];?>"/>
                </div>
                
                <div class="columnLeft  sharedBackGround" id="ColonnneGauche">
                    <label class="formText" for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="Entrez votre prénom" required
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_FIRSTNAME'])){
                                echo 'value="'.$_SESSION['USER_FIRSTNAME'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_FIRST_NAME].'"';
                            }
                        ?>
                    >
                </div>

                <div class="columnRight  sharedBackGround">
                    <label class="formText" for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Entrez votre nom" required
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_SURNAME'])){
                                echo 'value="'.$_SESSION['USER_SURNAME'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_SURNAME].'"';
                            }
                        ?>
                    >
                </div>

                <div class="fullLine  sharedBackGround">
                    <label class="formText" for="poste">Poste</label>
                    <textarea id="poste" name="poste" style="resize: none; height: 27px; color: grey;" readonly>
<?php
                        if (isset($_COOKIE[COOKIE_USER_POSTE])){
                            echo $_COOKIE[COOKIE_USER_POSTE];
                        }
                    ?></textarea>
                </div>

                <div class="columnLeft  sharedBackGround">
                    <label class="formText" for="titre">Titre</label>
                    <input type="text" id="titre" name="titre"
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_TITLE'])){
                                echo 'value="'.$_SESSION['USER_TITLE'].'"';
                            }
                            else {
                                if (isset($_COOKIE[COOKIE_USER_TITLE])){
                                    echo 'value="'.$_COOKIE[COOKIE_USER_TITLE].'"';
                                }
                                
                            }
                        ?>
                        >
            
                    <label class="formText" for="direction">Direction</label>
                    <?php
                        $myDirection = "";
                        if (isset($_SESSION['modified']) && isset($_SESSION['USER_DIRECTION'])){
                            $myDirection = $_SESSION['USER_DIRECTION'];
                        }
                        else {
                            $myDirection =  $_COOKIE[COOKIE_USER_DIRECTION];
                        }
                    ?>
                        <input type="hidden" name="directionName" id="directionName" value="<?php echo $myDirection;?>"/>
                        <select id="direction" name="direction" onchange="choixDirection()" title="Choisissez votre direction">
                    <?php
                        // Remplissage de la liste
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

                <div class="columnRight  sharedBackGround" id="ColonnneDroite">
                    <label class="formText" for="description">Description du poste</label>
                    <input type="text" id="description" name="description"
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_DESCRIPTION'])){
                                echo 'value="'.$_SESSION['USER_DESCRIPTION'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_DESCRIPTION].'"';
                            }
                        ?>
                        >

                    <label class="formText" for="service">Service</label>
                    <select id="service" name="service" title="Choisissez votre service">
                    </select>
                </div>

                <div class="fullLine  sharedBackGround">
                    <label class="formText" for="responsable">Responsable</label>
                    <select name="responsable" title="Nom de votre supérieur hiérarchique ou de votre 'N+1'">
                    <?php
                        $myChief = "";
                        if (isset($_SESSION['modified']) && isset($_SESSION['MANAGER_NAME'])){
                            $myChief = $_SESSION['MANAGER_NAME'];
                        }
                        else{
                            $myChief = $_COOKIE[COOKIE_MANAGER_NAME];
                        }

                        // Remplissage de la liste
                        echo "\t<option>".DEFAULT_MANAGER."</option>\n";
                        foreach($managers as $name=>$values)
                        {
                            $line = $values[0]." ".$values[1];
                            echo "\t\t\t\t\t\t<option value=\"".$line."\"";
                            if ($line == $myChief){
                                echo " selected ";
                            }
                            echo ">".$line."</option>\n";
                        }
                    ?>
                    </select>
                </div>
                
                <div class="columnLeft  sharedBackGround" id="ColonnneGauche2">
                    <label class="formText" for="telephone">Téléphone</label>
                    <input type="text" id="telephone" name="telephone"
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_PHONE'])){
                                echo 'value="'.$_SESSION['USER_PHONE'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_PHONE].'"';
                            }
                        ?>
                        >
                    
                    <label class="formText" for="email">Adresse mail</label>
                    <input type="text" id="email" name="email" required 
                        <?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_MAIL'])){
                                echo 'value="'.$_SESSION['USER_MAIL'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_MAIL].'"';
                            }
                        ?>
                        >
                </div>

                <div class="columnRight  sharedBackGround" id="ColonnneDroite2">
                        
                    <label class="formText" for="fax">Fax</label>
                    <input type="text" id="fax" name="fax"
<?php
                            if (isset($_SESSION['modified']) && isset($_SESSION['USER_FAX'])){
                                echo 'value="'.$_SESSION['USER_FAX'].'"';
                            }
                            else {
                                echo 'value="'.$_COOKIE[COOKIE_USER_FAX].'"';
                            }
?>
                        >
                </div>
                
                <div class="fullLine  sharedBackGround" style="padding-bottom:10px;">
                    <label class="formText" for="remarque">Remarques</label>
                    <textarea id="remarques" name="remarques" title="Remarques diverses concernant votre fiche individuelle..." style="height:200px;resize: none;">
<?php
                        if (isset($_SESSION['modified']) && isset($_SESSION['USER_REMARQUES'])){
                            echo $_SESSION['USER_REMARQUES'];
                        }
                    ?></textarea>
                    <input type="submit" value="Modifier" class="submit-button" title="Envoyer la fiche à la DOSI pour modification"/>
                    <button class="close-button-icon" onclick="smhCloseTab();" title="Fermer le formulaire et annuler les modifications">Fermer</button>
                </div>
            </div>
        </form>
    </body>
</html>
