<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   login.php
// --
// --	Auteur :   JHB
// --
// --	Date :      11/05/2018
// --
// --	Version :   3.4.2
// --
// --   Description : Formulaire de connexion d'un agent au serveur LDAP
// --
// -----------------------------------------------------------------------------------------------------

require_once('sharedConsts.php');
require_once('logManager.php');	

session_start();

header("Content-Type: text/html; charset=UTF-8");

?>
<!DOCTYPE html>
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>Connexion à l'Organigramme</title>
        <link media="screen" rel="stylesheet" type="text/css" href="css/login.css"/> 
        <link rel="stylesheet" type="text/css" href="css/modal.css" />
        <script src="js/cookies.js"></script>
        <script src="js/modal.js"></script>
        <link rel="stylesheet" href="css/font-awesome.min.css">
        <script type="text/javascript">

            // Retour à l'organigramme
            function goBack(){
                location.replace("<?php echo PAGE_ORGCHART; ?>");
            }
           
           // Vérification de la validité du formulaire
           function validationFormulaire(){
                var xhttp = new XMLHttpRequest();
                var form = document.forms['loginForm'];
                var login = encodeURIComponent(form['login'].value);
                var pwd = encodeURIComponent(form['pwd'].value);
                var errorMessage;
                var return_value;
                                              
                // Vérification de l'identifiant et du mot de passe
                xhttp.open("POST", "<?php echo PAGE_CONNECT_USER;?>", false);
                xhttp.setRequestHeader("Content-Type", "application/x-www-form-urlencoded");
                xhttp.send("login="+login+"&pwd="+pwd);
                
                // Récupération du code retour
                //
                if (xhttp.responseText.length > 0){
                    // Il y a un code retour !
                    return_value = JSON.parse(xhttp.responseText);
                    if (return_value.<?php echo RET_JSON_CODE_KEY;?> == "<?php echo RET_AUTH_OK;?>"){
                        
                        // La connexion est OK, on crée les cookies
                        document.cookie = COOKIE_USER_UID + "=" + login;                        // Le login saisi par l'utilisateur est bon !
                        document.cookie = COOKIE_USER_ACL + "=" + return_value.userACL;         // ses droits ...
                        document.cookie = COOKIE_DISPLAY_MODE + "=" + return_value.displayMode; // ... ce qu'il voit par défaut
                        document.cookie = COOKIE_USER_DN + "=" + return_value.dn;
                        document.cookie = COOKIE_USER_NAME + "=" + return_value.cn;
                        document.cookie = COOKIE_USER_FIRST_NAME + "=" + return_value.givenname;
                        document.cookie = COOKIE_USER_SURNAME + "=" + return_value.sn;
                        document.cookie = COOKIE_USER_TITLE  + "=" + return_value.title;
                        document.cookie = COOKIE_USER_PHONE + "=" + return_value.telephonenumber;
                        document.cookie = COOKIE_USER_MAIL + "=" + return_value.mail;
                        document.cookie = COOKIE_USER_SERVICE + "=" + return_value.service;
                        document.cookie = COOKIE_USER_DIRECTION + "=" + return_value.direction;
                        document.cookie = COOKIE_USER_FAX + "=" + return_value.facsimiletelephonenumber;
                        document.cookie = COOKIE_USER_PHOTO + "=" + return_value.smhphoto;
                        document.cookie = COOKIE_USER_POSTE + "=" + return_value.smhposte;
                        document.cookie = COOKIE_USER_DESCRIPTION + "=" + return_value.description;
                        document.cookie = COOKIE_MANAGER_NAME + "=" + return_value.responsable["cn"];
                        document.cookie = COOKIE_MANAGER_MAIL + "=" + return_value.responsable["mail"];

                        //document.cookie = "COOKIE_USER_SITE=" + return_value.site;
                        //
                        
                        // Fermeture de la fenêtre modale
                        return true;
                    }
                } else{
                    // ???
                    // ne devrait jamais exister
                    return_value = {messageErreur: "Erreur inconnue"};
                }

                // Affichage de l'erreur
                smhNotificationMessage("alert", "Saisie incorrecte", "<b>Erreur : </b>" + return_value.messageErreur,
                        "document.getElementById('pwd').value= ''; smhCloseNotification(); ");

                // Dans le doute on efface tous les cookies
                clearApplicationCookies();
                
                // Le formulaire reste visible
                return false; 
            }

        // Chargement du formulaire
        function setFocus(){
            document.getElementById('agentName').focus();
        }
        
        </script>
<?php

// Si une session  été ouverte avant d'arriver sur la page login, on la détruit pour déconnecter l'utilisateur
if (isset($_SESSION['connected'])){
    unset($_SESSION['connected']);
    
    $_SESSION = array();
    
    // Mes logs ...
    $from = "Deconnexion";
    if (isset($_SERVER['REMOTE_ADDR'])){
        $from = $from." - src:".$_SERVER['REMOTE_ADDR'];
    }
    $logs = new logManager($from, LOG_FOLDER, LOG_INF, null, null, false);
    
    if (isset($_COOKIE[COOKIE_USER_UID])){
        $logs->add("Deconnexion de ".$_COOKIE[COOKIE_USER_UID]);
    } else {
        $logs->add("Deconnexion");
    }
    
    // on vide le tableau qui contient les input des formulaires
    unset($_POST);
    
    // Aucun statut particulier ...
    echo '<script type="text/javascript">document.cookie="'.COOKIE_USER_ACL.'=0";</script></head>';
    echo '<script type="text/javascript">document.cookie="'.COOKIE_DISPLAY_MODE.'=0";</script></head>';
        
    // Nettoyage des cookies et de la session
    $_COOKIE = array();
    session_destroy();

    // Prépare la notification
?>
<body onload="clearApplicationCookies(); smhNotificationMessage('info','Deconnexion','Vous êtes maintenant déconnecté(e).\nUtilisez le formulaire pour vous reconnecter ou pour revenir à l\'Organigramme'); setFocus();">
<?php
}
else{    
?>
    </head>
    <body onload="setFocus();">
<?php
}
?>
        <div class="login-window">
            <div class="icon-user">
                <i class="fa fa-user-circle-o" aria-hidden="true"></i>
            </div>
            <div >
                <form method="post" id="loginForm"  onsubmit="return validationFormulaire();" action="<?php echo PAGE_ORGCHART;?>">
                    <div class="login-password">
                        <label>Identifiant :</label> 
                    </div>
                    <input type="text" name="login" id="agentName" value="" required/>
                    <div class="login-password">
                        <label>Mot de passe :</label>
                    </div>
                    <input type="password" id="pwd" name="pwd" value="" required/>
                    <div class="connection">
                        <input type="submit" value="Connexion" class="submit-button"/>
                    </div>
                </form>
            </div>
        </div>
        
        <!--    Lien vers la version non-authentifiée de l'organigramme      -->
        <div class="loginToolbar">
            <button class="backButton" value="Retour" onClick="goBack();" title="Retour à l'organigramme"><span>Retour</span></button>
        </div>
</html>
