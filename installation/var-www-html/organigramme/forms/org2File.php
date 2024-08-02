<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   org2File.php
// --
// --	Auteur :    JHB
// --
// --	Date :      22/03/2018
// --
// --	Version :   3.1.1
// --
// --   Description :   Export des agents d'une direction ou DGA au format tableur (ODS ou CSV)
// --                   
// --   Appel : {serveur}/forms/org2File.php[?callType:1 (appel par l'organigramme)]
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("../");

require_once("sharedConsts.php");
require_once("ldapConnection.php");

if (!isset($_POST['directionName'])){
include("servicesDirections.php");
session_start();
?>
<!DOCTYPE html>
<html>
    <head>
        <title><?php echo FORM_EXPORT_LIST;?></title>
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
        <body onload="smhNotificationMessage('info','<?php echo FORM_EXPORT_LIST;?>', 'Vous devez être connecté(e) et disposer d\'une adresse mail\npour demander un export de la liste des agents', 'smhCloseTab()');">
        </body>
    </html>
<?php
        exit();
    }
    
    // Liste des directions dépendants d'une DGA
    //
    function _getSubDirections($dirList, $DGADN){
        
        // Connexion à LDAP
        $ldapConnection = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
        if (false === $ldapConnection->connect()){
            return $dirList;
        }
        
        // Quelques vérifications ...
        if ($DGADN == NULL){
            return $dirList;
        }
        
        //$filter="(&(objectClass=organizationalUnit)(description=Direction *))";
        $filter="(objectClass=organizationalUnit)";
        $attributes = array("description");

        $searchRes=$ldapConnection->search($DGADN, $filter, $attributes, false);
        if ($searchRes == false){
            // Erreur dans la requête
            return $dirList;
        }
        
        $datas = $ldapConnection->getEntries($searchRes);
        if ($datas == false){
            // Pas de données
            return $dirList;
        }

        // Parcours de la liste des résultats
        $count = $datas["count"];
        for ($index=0; $index < $count; $index++){
            $dn = $datas[$index]["dn"];
            if (strpos($dn,"ou=Administration")===0)
            {
                $nom = "Administration";
            }
            else
            {
                $nom = $datas[$index]["description"][0];
            }

            $dirList[$nom] = $dn;
        }
        ksort($dirList);
        return $dirList;
    }
}
else{

    require_once('../PHPMailer/PHPMailerAutoload.php');
    require_once('../PHPMailer/class.phpmailer.php');
    require_once('../logManager.php');

    // Mes logs ...
    $clientAddr = "Liste des agents";
    if (isset($_SERVER['REMOTE_ADDR'])){
        $clientAddr = $clientAddr." - src:".$_SERVER['REMOTE_ADDR'];
    }
    $logs = new logManager($clientAddr, LOG_FOLDER, LOG_INF, null, null, false);

    // Nom de la direction        
    $direction = $_POST['directionName'];
    
    // Nom du fichier à générer
    if (isset($_POST['destFilename'])){
        $fileName = $_POST['destFilename'];
    }
    else{
        $fileName = DEF_OUTPUT_FILE_NAME;
    }

    if (0 == strcmp($direction, DEFAULT_DIRECTION) || 
        0 == strlen($fileName)){
        echo "Paramètres invalides";
        exit();
    }

    // Génération de l'URL
    //
    $url = URL_LDAP2XML_GENERATOR."?".CMD_OUTPUT_FILE_NAME."=".urlencode($fileName);
    
    // Tous les agents ?
    if (isset($_POST['allAgents'])){
        $fileFormat = EXT_CSV;  // Par défaut au format CSV
        $url = $url."&".CMD_ALL_AGENTS."=1";
    }else{
        // Nom de la direction
        $url = $url."&".CMD_DIRECTION_NAME."=".urlencode($direction);

        // Tous les managers ?
        if (isset($_POST['showAllManagers'])){
            $url = $url."&".CMD_SHOW_ALL_MANAGERS."=1";
        }

        // Affichage des détails
        if (isset($_POST['showDetails'])){
            $url = $url."&".CMD_SHOW_DETAILS."=1";
        }

        // Un onglet par direction
        if (isset($_POST['oneTabForEach'])){
            $url = $url."&".CMD_MULTIPLE_TABS."=1";
        }

        // Format de sortie
        $fileFormat = $_POST['fileFormat'];
        $url = $url."&".CMD_FILE_FORMAT."=$fileFormat";
    }

    // Envoi par mail ?
    if (isset($_POST['email'])){
        $mailAddr = $_POST['email'];
        $url = $url."&".CMD_DEST_EMAIL."=".$mailAddr;
    }
    else{
        $mailAddr="";
    }

    // Je récupére le contenu dans un fichier temporaire
    // => génération d'un nom de fichier unique
    $tempFile = "../outputs/gen-".strval(random_int(1, 99999)).".$fileFormat";
    $call = curl_init();
    curl_setopt($call, CURLOPT_URL, $url);
    curl_setopt($call, CURLOPT_HEADER, 0);
    $fp = fopen($tempFile, "w");
    if (FALSE === $fp){
        // Impossible d'ouvrir le fichier en écriture
        $ret = false;
    }else{
        curl_setopt($call, CURLOPT_FILE, $fp);
        $ret = curl_exec($call);
        curl_close($call);
        fclose($fp);
    }
    
    if ($ret !== false){
        // Je peux envoyer ce fichier par mail
        if (strlen($mailAddr)>0){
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
            $mail->Subject = "Liste des agents";
            $mail->AddAddress($mailAddr);
            $mail->AddAttachment($tempFile, "$fileName.$fileFormat");
            if (isset($_POST['allAgents'])){
                $mail->MsgHTML("Bonjour</br>Veuillez trouver ci-joint la liste de tous les agents de ".APP_ORGANIZATION_NAME."</br>Cordialement");
            }else{
                $mail->MsgHTML("Bonjour</br>Veuillez trouver ci-joint la liste des agents de \"".$direction."\"</br>Cordialement");
            }
            $envoi = $mail->Send();
            
            //
            // Affichage du message de retour
            //
?>
<html>
    <head>
        <title><?php echo FORM_EXPORT_LIST;?></title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <link rel="stylesheet" type="text/css" href="../css/modal.css" />
        <script src="../js/modal.js"></script>
        <script type="text/javascript">
            // Chargement de la page
            function loadPage(){
<?php
                if($envoi===false) {
                    $message = preg_replace("[\r\n]", '', $mail->ErrorInfo);
                    $logs->add("Erreur lors de l'envoi à $mailAddr. Message : $message");
?>
                    smhNotificationMessage('alert','<?php echo FORM_EXPORT_LIST;?>','Erreur lors de l\'envoi du mail.\n<?php echo $message;?>', 'smhCloseTab()');
<?php
                }
                else{
                    $logs->add("Liste envoyée avec succès à $mailAddr");
                    echo "smhNotificationMessage('info','".FORM_EXPORT_LIST."','La liste des agents a été envoyée avec succès à ".$mailAddr."','smhCloseTab()');";

                    // Je peux supprimer le fichier
                    unlink($tempFile);
                }
?>
            }
        </script>
    </head>
    <body id="body" onload="loadPage();">
    </body>
</html>
<?php
        }
        else{
            // ... ou directement au navigateur (mode téléchargement)
            $fileSize = filesize($tempFile);
            if ($fileSize!==false && $fileSize > 0)
            {
                // Génération de l'entete du fichier		
                if (0 === strcmp($fileFormat, EXT_ODS)){
                    header("Content-type: application/vnd.oasis.opendocument.spreadsheet");
                }else{
                    header("Content-type: text/csv");
                }
                header("Content-Length: ".$fileSize);
                header("Content-Disposition: attachement; filename=$fileName.$fileFormat");

                // Transfert du fichier
                readfile($tempFile);

                // Je peux supprimer le fichier
                unlink($tempFile);
            }
        }
    } // if ($ret !== false){
    else{
        // Erreur CURL
        ?>
<html>
    <head>
        <title><?php echo FORM_EXPORT_LIST;?></title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <link rel="stylesheet" type="text/css" href="../css/modal.css" />
        <script src="../js/modal.js"></script>
        <script type="text/javascript">
            // Chargement de la page
            function loadPage(){
                smhNotificationMessage('alert','<?php echo FORM_EXPORT_LIST; ?>','Erreur lors de la connexion avec le serveur de données','window.history.back()');
            }
        </script>
    </head>
    <body id="body" onload="loadPage();">
    </body>
</html>
<?php   
    }

    exit();
}

    /*else*/{
        /* Choix des directions */
        $useList = false;
        $dirList = array();
        $myDirection = $_COOKIE[COOKIE_USER_DIRECTION];
        $myDN = $_COOKIE[COOKIE_USER_DN];

        /*
        $myDN = "uid=r.perol,ou=Administration,ou=DGA-R,ou=DGS,ou=Maison Communale,ou=Users,dc=smh,dc=fr";
        $myDirection =  "Direction Générale Adjointe Ressources";
        */
        
        /* Si l'agent appartient à une DGA, remplir la liste (ou la DOSI) */    
        $fpos = strpos($myDN, LDAP_PREFIX_OU);   // Le premier "OU" ...
        $spos = strpos($myDN, LDAP_PREFIX_OU, $fpos+1); // Le second
        $pos = strpos($myDN,LDAP_DGA_OU);       // Ou se trouve "DGA"
        //echo "fpos : $fpos</br>spos : $spos</br>pos : $pos</br>";
        if ($pos === $fpos || $pos === $spos){
            $dgDN = substr($myDN, $pos);
            $dirList[$myDirection]=$myDN;           // Ajout de la DGA
            $dirList = _getSubDirections($dirList, $dgDN);
            $useList = true;
        }else{
            
            if (hasTheRight(SMH_VIEW_STRUCT)){ 
                // Les membres de la DOSI ainsi que la DG et les membres du groupe DRH ont accès à toutes les directions et DGA ...
                $dirList = _getDirections(true, false);
                $useList = true;
            }
            else{
                // Sinon par défaut juste la direction de l'agent
                $dirList[$myDirection]=STR_AGENTS;
            }
        }
    }

?>       
        <script type="text/javascript">
            // Le formulaire est-il valide ?
            function validateForm(){
                var liste = document.getElementById("direction");
                var selectedIndex = liste.selectedIndex;
                if (selectedIndex <=0 ){
                    return false;
                }

                return true;
            }

            // Gestion de la case à cocher "Tous mles agents"
            function selectAllAgents(){
                var checkBox = document.getElementById("allAgents");
                if (checkBox != null){
                    if (checkBox.checked == true){
                        // On desactive tous les contrôles du formulaire
                        document.getElementById('direction').setAttribute("disabled", "disabled");
                        document.getElementById('showAllManagers').setAttribute("disabled", "disabled");
                        document.getElementById('showDetails').setAttribute("disabled", "disabled");
                        document.getElementById('oneTabForEach').setAttribute("disabled", "disabled");

                        // Le format du fichier est CSV
                        document.getElementById('fileFormat').selectedIndex = 0;
                        document.getElementById('fileFormat').setAttribute("disabled", "disabled");

                        // Nom du fichier
                        changeFilename( "<?php echo STR_AGENTS?>");
                    }
                    else{
                        document.getElementById('direction').removeAttribute("disabled");
                        document.getElementById('showAllManagers').removeAttribute("disabled");
                        document.getElementById('showDetails').removeAttribute("disabled");
                        document.getElementById('oneTabForEach').removeAttribute("disabled");

                        // On remet le nom du fichier
                        choixDirection();
                    }
                }
            }

            // Changement du nom du fichier (avec ajout de la date du jour)
            function changeFilename(baseName){
                
                // Formatage de la date
                var date = new Date();
                var dateString = "-" + date.getFullYear();
                var value = 1 + date.getUTCMonth();
                if (value < 10){
                    dateString = dateString + "0" + value;
                }else{
                    dateString = dateString + value;
                }
                value = date.getUTCDate();
                if (value < 10){
                    dateString = dateString + "0" + value;
                }else{
                    dateString = dateString + value;
                }

                document.getElementById("destFilename").value = baseName + dateString;
            }

            // L'utilisateur a choisi une direction dans la liste
            function choixDirection() {
                var liste = document.getElementById("direction");
                var selectedIndex = liste.selectedIndex;
                
                if (selectedIndex <= 0){
                    /* rien de selectionné */
                    document.getElementById("destFilename").value = "";
                    return;
                }
                
                var dirOU = liste.options[selectedIndex].text;
                var isDG = false;
                
                if (dirOU.indexOf("<?php echo LDAP_OU_NAME_DGS;?>") != -1 ||
                dirOU.indexOf("<?php echo LDAP_OU_NAME_DGA;?>") != -1){
                    isDG = true;
                }
                
                if (dirOU == "<?php echo DEFAULT_DIRECTION;?>" || !isDG){
                    activateTab(false);
                }else{
                    //activateTab(true);
                    activateTab(false);
                }

                // On conserve le nom de la direction
                document.getElementById('directionName').value = dirOU;

                // On propose un nom de fichier
                if (dirOU != "<?php echo DEFAULT_DIRECTION;?>"){
                    var dn = document.getElementById("direction").value;
                    if (dn == "<?php echo STR_AGENTS?>"){
                        name = dn;
                    }
                    else{
                        var pos = dn.indexOf(",");
                        name = dn.substring(3, pos);
                    }
                    
                    changeFilename(name);
                }
            }

            /* Affichage/masquage du nom de l'agent dont on récupère le poste */
            function activateEmail(activate){
                var email = document.getElementById('email');
                if (activate == 0){
                    email.setAttribute("disabled", "disabled");
                }
                else{
                    email.removeAttribute("disabled");
                }
            }

            /* Activation / désaction de la case à chocher "Un onglet par direction" */
            function activateTab(activate){
                var check = document.getElementById('oneTabForEach');
                if (activate == false){
                    check.setAttribute("disabled", "disabled");
                }
                else{
                    check.removeAttribute("disabled");
                }
            }

           /* Chargement de la page */
            function loadPage(){
                choixDirection();
            }
        </script>
    </head>
    <body id="body" bgcolor="#f2f2f2" onload="loadPage();">
        <form name="formulaire" onsubmit="return validateForm();" method="post" action="<?php echo FORM_EXPORT_ORG;?>">
            <div class="formContainer sharedBackGround" id="printableContainer">
                <div class="formHeader sharedBackGround">
                    <div class="headerBlock" width="20%"><img src="<?php echo IMAGES_PATH.'/'.IMAGES_CITY_LOGO;?>" width="120" height="120"></div>
                    <div class="headerBlock formTitleText" width="60%" style="text-align: center;">Liste des agents</div>
                    <div class="headerBlock formSmallText" width="20%" style="text-align: right; padding-right: 15px;">
<?php
                        echo "le&nbsp;".date("j/n/Y");
?>
                    </div>
                </div>
                <div class="titleLevel1 formLargeText sharedBackGround">Paramètres</div>
                
                <div class="fullLine" style="margin-top:6px;">
                    <input type="checkbox" name="allAgents" id="allAgents" onchange="selectAllAgents()">
                    <label for="allAgents">Tous les agents</label>
                </div>
                
                <div class="columnLeft sharedBackGround" style="margin-top:12px; margin-left:60px;">
                    <label class="formText">Direction</label>
                    
                    <input type="hidden" name="directionName" id="directionName" value="<?php echo $myDirection;?>"/>
                    <select id="direction" name="direction" onchange="choixDirection()" title="Direction de l'agent">
                <?php
                    // Remplissage de la liste des directions
                    echo "\t\t<option>".DEFAULT_DIRECTION."</option>\n";
                    foreach($dirList as $name=>$dn)
                    {
                        echo "<option value=\"".$dn."\"";
                        if ($name == $myDirection){
                            echo " selected ";
                        }
                        echo ">".$name."</option>\n";
                    }
                ?>
                    </select>
                </div>
                <div class="fullLine" style="margin-left:60px;">
                    <input type="checkbox" name="showAllManagers" id="showAllManagers" title="Affichage des encadrants qui ne sont pas directement dans la direction choisie (DGA, DGS, ...)">
                    <label for="showAllManagers">Affichage de tous les encadrants</label>
                </div>
                <div class="fullLine" style="margin-left:60px;">
                    <input type="checkbox" name="showDetails" id="showDetails" title="Affichage le nombre d'agent encadrés par chaque responsable" checked>
                    <label for="showDetails">Affichage du nombre d'agents encadrés</label></br>
                </div>
                <div class="fullLine" style="margin-left:60px;">
                    <input type="checkbox" name="oneTabForEach" id="oneTabForEach" checked
<?php
                    if (!$useList){ echo " disabled";}
?>
                    >
                    <label for="oneTabForEach">Un onglet par direction</label>
                </div>

                <div class="titleLevel1 formLargeText sharedBackGround">Fichier</div>
                <div class="columnLeft  sharedBackGround" id="ColonnneGauche">
                    <label class="formText" for="destFilename">Nom du fichier à générer</label>
                    <input type="text" id="destFilename" name="destFilename" placeholder="Fichier" required>
                </div>
                <div class="columnRight  sharedBackGround" id="ColonnneDroite">
                    <label class="formText" for="fileFormat">Format du fichier</label>
                    <select id="fileFormat" name="fileFormat" title="Formats disponibles">
                    <option value="csv">Tableau CSV</option>
                    <option value="ods">Fichier LibreOffice</option>
                    </select>
                </div>
                <div class="fullLine"/>
                <div class="columnLeft">
                    <input type="radio" name="typeEnvoi" id="onLine" onClick="activateEmail(0);" checked><label for="onLine">Téléchargement</label>
                </div>
                <div class="fullLine"/>
                <div class="columnLeft" style="margin-left:0px;margin-top:4px;width:115px;">
                    <input type="radio" name="typeEnvoi" id="sendByMail" onClick="activateEmail(1);">
                    <label for="sendByMail">Envoi par mail</label>
                </div>
                <div class="columnLeft" style="padding-bottom:0px; left:120px;">
                     <input style="margin-top:0px; margin-bottom:0px;" type="email" name="email" id="email" disabled title="Mèl auquel sera envoyé le fichier" <?php if (isset($_COOKIE[COOKIE_USER_MAIL])){echo 'value="'.$_COOKIE[COOKIE_USER_MAIL].'"';}?>required/>
                </div>
                <div class="columnRight">
                </div>
            </div>
            <div class="formFooter" style="margin-top:36px;">
                <input type="submit" name="submit-button" value="Générer" class="submit-button" title="Générer le fichier"/>
                <button class="close-button-icon" onclick="smhCloseTab();" title="Fermer ce formulaire">Fermer</button>
            </div>
        </form>
    </body>
</html>
