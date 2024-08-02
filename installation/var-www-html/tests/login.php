<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	login.php
// --
// --	Auteur : JHB
// --
// --	Date : 29/06/2017
// --
// --	Version : 1.1.1
// --
// --   Description : Formulaire de connexion d'un agent au(x) serveur(s) LDAP
// --
// -----------------------------------------------------------------------------------------------------
require_once('sharedConsts.php');

session_start();
// Si une session  été ouverte avant d'arriver sur la page login, on la détruit pour déconnecter l'utilisateur
if (isset($_SESSION['connected'])){
    $_SESSION = array();
    // on vide le tableau qui contient les input des formulaires
    unset($_POST);
    // la valeur de COOKIE_ANONYME est remise à 0 pour éviter d'avoir un organigramme en version anonyme même déconnecté
    echo '<script type="text/javascript">document.cookie="COOKIE_ANONYME=0";</script>';
    // on vide les cookies
    $_COOKIE = array();
    // enfin on détruit la session
    session_destroy();
    // on met la valeur de $deco à 1 pour afficher un message à l'utilisateur
    $deco = 1;
}
else{
    // on met la valeur de $deco à 0 si on vient d'arriver sur la page ou si on la recharge
    // pour éviter d'afficher le message de déconnexion
    $deco = 0;
}

?>


<!DOCTYPE html>
<html>
    <head>
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <title>Connexion</title>
        <link href="ldap2dir/css/login-style.css" media="screen" rel="stylesheet" type="text/css" /> 
<!--         <link rel="stylesheet" type="text/css" href="ldap2dir/css/smh.css" /> -->
        <script src="https://use.fontawesome.com/302814b5ac.js"></script>
        
        <script type="text/javascript">
                      
           //Vérification de la validité du formulaire
           function validationFormulaire(){
                var xhttp = new XMLHttpRequest();
                var form = document.forms['loginForm'];
                var login = form['login'].value;
                var pwd = form['pwd'].value;
                var errorMessage;
                var return_value;
                
                if (login == "" || pwd == ""){
                    alert("Login ou mot de passe manquant");
                    return false;
                }
                                
                //vérification de l'identifiant et du mot de passe
                xhttp.open("POST", "connectUser.php", false);
                xhttp.setRequestHeader("Content-type", "application/x-www-form-urlencoded");
                xhttp.send("login="+login+"&pwd="+pwd);
                
                // Récupération des codes retour
                return_value = JSON.parse(xhttp.responseText);
                //alert(xhttp.responseText);

                if (return_value.codeRetour == "<?php echo RET_AUTH_OK;?>"){
                    
                    // La connexion est OK, on crée les cookies
                    document.cookie = "COOKIE_USER_UID=" + login;    // Le login saisi par l'utilisateur est bon !
                    document.cookie = "COOKIE_USER_NAME=" + return_value.cn;
                    document.cookie = "COOKIE_USER_FIRST_NAME=" + return_value.givenname;
                    document.cookie = "COOKIE_USER_SURNAME=" + return_value.sn;
                    document.cookie = "COOKIE_USER_PHONE=" + return_value.telephonenumber;
                    document.cookie = "COOKIE_USER_MAIL=" + return_value.mail;
                    document.cookie = "COOKIE_DRH_MEMBER=" + return_value.smhDRHMember;
                    document.cookie = "COOKIE_USER_SITE=" + return_value.site;
                    document.cookie = "COOKIE_USER_FAX=" + return_value.facsimiletelephonenumber;
                    document.cookie = "COOKIE_USER_DIRECTION=" + return_value.direction;
                    document.cookie = "COOKIE_USER_SERVICE=" + return_value.service;
                    document.cookie = "COOKIE_USER_POSTE=" + return_value.smhposte;
                    document.cookie = "COOKIE_USER_DESCRIPTION=" + return_value.description;
                    document.cookie = "COOKIE_USER_GRADE=" + return_value.title;
                    document.cookie = "COOKIE_MANAGER_NAME=" + return_value.responsable["cn"];
                    document.cookie = "COOKIE_MANAGER_MAIL=" + return_value.responsable["mail"];
                    document.cookie = "COOKIE_USER_PHOTO=" + return_value.smhphoto;
                    
                    // Fermeture de la fenêtre modale
                    return true;
                }
            
                // Affichage de l'erreur
                //
                switch (return_value.codeRetour) {
                    case <?php echo RET_KO_INVALID_PARAMETERS;?>:
                        errorMessage = <?php echo "\"".RET_KO_INVALID_PARAMETERS_MSG."\"";?>;
                        break;
                    case <?php echo RET_KO_INVALID_CREDENTIALS;?>:
                        errorMessage = <?php echo "\"".RET_KO_INVALID_CREDENTIALS_MSG."\"";?>;
                        break;
                    case <?php echo RET_KO_UNKNOWN_USER;?>:
                        errorMessage = <?php echo "\"".RET_KO_UNKNOWN_USER_MSG."\"";?>;
                        break;
                    default:
                        errorMessage = "Erreur inconnue";
                }

                alert("Erreur\n" + errorMessage);

                // Dans le doute on efface tous les cookies
                document.cookie = "COOKIE_USER_UID=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_NAME=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_FIRST_NAME=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_SURNAME=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_PHONE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_MAIL=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_DRH_MEMBER=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_SITE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_FAX=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_DIRECTION=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_SERVICE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_POSTE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_DESCRIPTION=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_GRADE=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_MANAGER_NAME=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_MANAGER_MAIL=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                document.cookie = "COOKIE_USER_PHOTO=; expires=Thu, 01 Jan 1970 00:00:00 UTC; path=/;";
                
                // Le formulaire reste visible
                return false; 
            }
        
        </script>
        
    </head>
    <body>
        <div class="login-window">
            <div class="icon-user">
                <i class="fa fa-user-circle-o" aria-hidden="true"></i>
            </div>
            <div >
                <form method="post" id="loginForm"  onsubmit="return validationFormulaire();" action="<?php echo PAGE_ORGCHART;?>">
                    <div class="login-password">
                        Identifiant : 
                    </div>
                    <input type="text" name="login" value="" required/>
                    <div class="login-password">
                        Mot de passe : 
                    </div>
                    <input type="password" name="pwd" value="" required/>
                    <div class="connection">
                        <input type="submit" name="connexion" value="Connexion"/>
                    </div>
                </form>

                <?php
                    // on conseille à l'utilisateur de fermer son navigateur pour confirmer la déconnexion
                    if($deco == 1){
                        echo "<div class=\"deco\">Vous êtes maintenant déconnecté(e).</br>
                        Veuillez fermer votre navigateur pour confirmer la déconnexion.</div>";
                    }
                ?>
            </div>
        </div>
<!--    Lien vers la version non-authentifiée de l'organigramme      -->
        <a href="<?php echo PAGE_ORGCHART;?>" style="color: blue !important">Retour à la page d'accueil <i class="fa fa-external-link-square" aria-hidden="true"></i></a>
    </body>
</html>
