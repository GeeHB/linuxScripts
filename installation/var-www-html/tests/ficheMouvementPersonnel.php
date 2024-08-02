<?php
    session_start();

    // Si la session a expiré ou si l'utilisateur n'est pas connecté
    if (!isset($_SESSION['connected'])){
        echo '<script type="text/javascript">alert("Vous devez être connecté(e) pour remplir une fiche de mouvement de personnel");';
        echo 'window.location.replace(\'login.php\');</script>';
        exit();
    }
    
    // L'utilisateur est connecté
    $_SESSION['connected'] = 1;
    
    // dépendances
    require_once("sharedConsts.php");
    require ('PHPMailer/PHPMailerAutoload.php');
    require('PHPMailer/class.phpmailer.php');

    // On teste l'existance de la variable correspondant au premier input
    // Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
    // Dans ce cas on peut commencer l'écriture du mail
    if (isset($_POST['date'])){
        
        $_SESSION['modified_form'] = 1;

        // Faire une liste des destinataires : DOSI, utilisateur etc
        $destinataires = array('jhb@saintmartindheres.fr');
    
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
        // pas de debug
        $mail->SMTPDebug = 0;
        // adresse de l'hébergeur
        $mail->Host = 'smtp.saintmartindheres.fr';
        // pas d'authentification
        $mail->SMTPAuth = false;
        //$mail->Port = 25; // Par défaut
        $mail->Port = 25;
        // Modifier l'encodage du mail
        $mail->CharSet = "utf-8";
        // le message est au format HTML
        $mail->IsHTML(true);
        // Expéditeur
        $mail->SetFrom('mvt-personnel@saintmartindheres.fr', 'Administration');
        // Destinataire
        $mail->AddAddress($_POST['email'], $_POST['prenom']);
        // Ajouter une liste de destinataires
        foreach ($destinataires as $address){
            $mail->AddCC($address, "Administration");
        }
        // Objet du mail
        $mail->Subject = '[Mouvement de personnel] - ' . $_POST['prenom'];
        // Message au format HTML
        $msg_HTML = '<h1 style="text-align: center; font-size: 30px"><strong>Mouvement de personnel</strong></h1>'.'<h2 style="font-size : 24px">Mouvement</h2>'.'<p style="margin-left : 3em; font-size : 18px">'."Date d'application : " . $_POST['date'] . "<br/>Type : " . $_POST['typemvt'] . '<br/>Statut : ' . $_POST['statut'] . '<br/>';
        // enregistrement des inputs dans des variables de session
        $_SESSION['DATE'] = $_POST['date'];
        $_SESSION['TYPE-MVT'] = $_POST['typemvt'];
        $_SESSION['STATUT'] = $_POST['statut'];
        if (strcmp($_POST['statut'], 'Non-permanent') == 0){
            $msg_HTML .= "Date départ : " . $_POST['depart'] . "<br/>";
            $_SESSION['DEPART'] = $_POST['depart'];
        }
        $msg_HTML .= "En remplacement de l'agent : " . $_POST['remplacement'] . "</p><br/>";
        $_SESSION['REMPLACEMENT'] = $_POST['remplacement'];
        $msg_HTML .= '<h2 style="font-size : 24px">Informations sur l\'agent</h2>';
        $msg_HTML .= '<p style="margin-left : 3em; font-size : 18px">';
        $msg_HTML .= 'Prénom - Nom : ' . $_POST['prenom'] . '<br/>';
        $_SESSION['NAME'] = $_POST['prenom'];
        $msg_HTML .= 'Fonction : ' . $_POST['poste'] . '<br/>';
        $_SESSION['POSTE'] = $_POST['poste'];
        $msg_HTML .= 'Description : ' . $_POST['description'] . '<br/>';
        $_SESSION['DESCRIPTION'] = $_POST['description'];
        $msg_HTML .= 'Service : ' . $_POST['service'] . '<br/>';
        $_SESSION['SERVICE'] = $_POST['service'];
        if (isset($_POST['fax']) && strcmp($_POST['fax'], "") != 0){
            $msg_HTML .= 'Fax : ' . $_POST['fax'] . '<br/>';
            $_SESSION['FAX'] = $_POST['fax'];
        }
        $msg_HTML .= 'Adresse du site : ' . $_POST['adresse-site'] . '<br/>';
        $_SESSION['SITE'] = $_POST['adresse-site'];
        $msg_HTML .= 'Nom du responsable : ' . $_POST['responsable'] . '<br/>';
        $_SESSION['RESPONSABLE'] = $_POST['responsable'];
        $msg_HTML .= 'Adresse mail du responsable : ' . $_POST['responsable-mail'] . '</p><br/>';
        $_SESSION['RESPONSABLE-MAIL'] = $_POST['responsable-mail'];
        
        // Besoins informatiques et téléphoniques
        $msg_HTML .= '<h2 style="font-size : 24px">Besoins informatiques et téléphoniques</h2>';
        $msg_HTML .= '<p style="margin-left : 3em; font-size : 18px">';
        $msg_HTML .= 'Poste de travail : ' . $_POST['poste-travail'] . '<br/>';
        $_SESSION['POSTE-TRAVAIL'] = $_POST['poste-travail'];
        if (strcmp($_POST['poste-travail'], "Non") == 0){
            $msg_HTML .= "Reprend le poste de " . $_POST['posteDe'] . '<br/>';
            $_SESSION['POSTE-DE'] = $_POST['posteDe'];
        }
        $msg_HTML .= 'Téléphone : ' . $_POST['telephone'] . '<br/>';
        $_SESSION['PHONE'] = $_POST['telephone'];
        $msg_HTML .= "E-mail : " . $_POST['email'] . '<br/>';
        $_SESSION['MAIL'] = $_POST['email'];
        if (isset($_POST['alias']) && strcmp($_POST['alias'], "") != 0){
            $msg_HTML .= 'Alias : ' . $_POST['alias'] . '<br/>';
            $_SESSION['ALIAS'] = $_POST['alias'];
        }
        if (isset($_POST['logiciels']) && strcmp($_POST['logiciels'], "") != 0){
            $msg_HTML .= "Logiciels : " . $_POST['logiciels'] . "<br/>";
            $_SESSION['LOGICIELS'] = $_POST['logiciels'];
        }
        if (isset($_POST['remarques']) && strcmp($_POST['remarques'], "") != 0){
            $msg_HTML .= "Remarques : " . $_POST['remarques'];
            $_SESSION['REMARQUES'] = $_POST['remarques'];
        }
        $msg_HTML .= "</p>";

        $mail->MsgHTML($msg_HTML);

        // Envoi du mail avec gestion des erreurs
        $envoi = $mail->Send();
        //$envoi = true;
        $_SESSION['mail_sent'] = $envoi;
        if(!$envoi) {
            $_SESSION['mail_error'] = $mail->ErrorInfo;
        } 

    }
?>



<!DOCTYPE html>
<html>
    <head>
        <title>Mouvement de Personnel</title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
        <link rel="stylesheet" type="text/css" href="ldap2dir/css/mvt-perso-style.css" />
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
        
<!--    Liens pour le datepicker      -->
        <link rel="stylesheet" href="//code.jquery.com/ui/1.12.1/themes/base/jquery-ui.css">
        <link rel="stylesheet" href="/resources/demos/style.css">
        <script src="https://code.jquery.com/jquery-1.12.4.js"></script>
        <script src="https://code.jquery.com/ui/1.12.1/jquery-ui.js"></script>
        
        <script type="text/javascript">
            
            function validation_formulaire(){
                var date = false;                
                date = valider_dates();
                return date;
            }
            
            function valider_dates(){
                
                var app_date = document.getElementById("app_date").value;
                var dep_date = document.getElementById("depart").value;
                if (dep_date !== null && dep_date != ""){
                    //alert("valider_dates");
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
                obj.setAttribute("required", "required");
            }
            
            function optional_field(id){
                // lorsque l'on décoche un radio button lié à un input de type texte, l'input de type texte devient optionnel
                var obj = document.getElementById(id);
                obj.removeAttribute("required");
            }
            
            // fonction du datepicker
            $( function() {
                $( "#depart" ).datepicker();
            } );
            $( function() {
                $( "#app_date" ).datepicker();
            } );
            
        </script>

    </head>


    <body id="body">

        <h1 id="pageTitle">Mouvement de personnel</h1>
        <form id="mvt" name="formulaire" method="post" onsubmit="return validation_formulaire();" action="fiche-mouvement-de-personnel.php">
        
            <div id="mouvement" class="big-box">
                <h2>Mouvement</h2>
                <div class="box">

                    <div class="little-box">
                        Date d'application : 
                        <input type="date" name="date" id="app_date" placeholder="mm/jj/aaaa" 
                            <?php
                            // on affiche la valeur modifiée si elle existe
                                if (isset($_SESSION['modified_form'])){
                                    echo 'value="' . $_SESSION['DATE'] . '"';
                                }
                            ?>
                        required/>
                    </div>

                    <div class="little-box" style="padding-bottom : 5em">
                        <div style="width : 360px;">
                            Type : 
                            <span style="float : right">
                                <input type="radio" name="typemvt" value="Arrivée"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['TYPE-MVT'], "Arrivée") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                required/> Arrivée </br>
                                <input type="radio" name="typemvt" value="Départ"
                                <?php
                                    if (isset($_SESSION['modified_form'])){
                                        if (strcmp($_SESSION['TYPE-MVT'], "Départ") == 0){
                                            echo ' checked ';
                                        }
                                    }
                                ?>
                                /> Départ </br>
                                <input type="radio" name="typemvt" value="Mouvement interne"
                                <?php
                                    if (isset($_SESSION['modified_form'])){
                                        if (strcmp($_SESSION['TYPE-MVT'], "Mouvement interne") == 0){
                                            echo ' checked ';
                                        }
                                    }
                                ?>
                                /> Mouvement interne
                            </span>
                        </div>
                    </div>

                    <div class="little-box" style="padding-bottom : 5em">
                        <div style="width : 672px;">
                            Statut : 
                            <span style="float : right">
                                <input type="radio" name="statut" value="Permanent" onClick="optional_field('depart');" 
                                <?php
                                    if (isset($_SESSION['modified_form'])){
                                        if (strcmp($_SESSION['STATUT'], "Permanent") == 0){
                                            echo ' checked ';
                                        }
                                    }
                                ?>
                                required/> Permanent </br>
                                <input type="radio" name="statut" value="Non-permanent" id="non-permanent" onClick="require_field('depart');"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['STATUT'], "Non-permanent") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                /> Non-permanent - Date de départ : 
                                <input type="date" name="depart" id="depart" placeholder="mm/jj/aaaa"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['DEPART'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                    
                    <div class="little-box">
                        En remplacement de l'agent : <input type="text" name="remplacement" placeholder="Nom de l'agent" 
                            <?php
                                if (isset($_SESSION['modified_form'])){
                                    echo 'value="' . $_SESSION['REMPLACEMENT'] . '"';
                                }
                            ?>
                        />
                    </div>
                </div>
            </div>
            
            
            <div id="infos-agent" class="big-box">
                <h2>Informations sur l'agent</h2>

                <div class="box">

                    <div class="little-box">
                        <div style="width : 1080px; padding-bottom : 1em">
                            <div style="float : left; text-align : right; width : 450px;">
                                Prénom - Nom : 
                                <input type="text" id="name" name="prenom" placeholder="Prénom et nom" 
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['NAME'] . '"';
                                        }
                                        else {
                                            echo 'value="' . $_COOKIE['COOKIE_USER_NAME'] . '"';
                                        }
                                    ?>
                                    required
                                />
                            </div>
                        </div>                        
                    </div>

                    <div class="little-box">
                        <div style="width : 60em; padding-bottom : 1em">
                            <div style="float : left; text-align : right; width : 25em">
                                Fonction : 
                                <input type="text" name="poste" placeholder="Fonction" required
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['POSTE'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_POSTE']) && strcmp($_COOKIE['COOKIE_USER_POSTE'], "") != 0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_POSTE'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_DESCRIPTION']) && strcmp($_COOKIE['COOKIE_USER_DESCRIPTION'],  "") != 0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_DESCRIPTION'] . '"';
                                        }
                                    ?>
                                />
                            </div>
                            <span style="float : right">
                                Description du poste : 
                                <input type="text" name="description" placeholder="Description du poste" required
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['DESCRIPTION'] .'"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_DESCRIPTION']) && strcmp($_COOKIE['COOKIE_USER_DESCRIPTION'], "")!=0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_DESCRIPTION'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_POSTE']) && strcmp($_COOKIE['COOKIE_USER_POSTE'], " ") != 0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_POSTE'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                    <div class="little-box">
                        <div style="width : 60em; padding-bottom : 1em">
                            <div style="float : left; text-align : right; width : 25em">
                                Service : 
                                <input type="text" name="service" placeholder="Service" required
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['SERVICE'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_SERVICE']) && strcmp($_COOKIE['COOKIE_USER_SERVICE'], "") != 0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_SERVICE'] . '"';
                                        }
                                    ?>
                                />
                            </div>
                            <span style="float : right">
                                Fax : <input type="text" name="fax" placeholder="Fax"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['FAX'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_USER_FAX']) && strcmp($_COOKIE['COOKIE_USER_FAX'], "") != 0){
                                            echo 'value="' . $_COOKIE['COOKIE_USER_FAX'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
<!--                     Champ renseigné -->
                    <div class="little-box">
                        <div style="width : 60em; padding-bottom : 1em">
                            <div style="float : left; text-align : right; width : 25em">
                                Adresse du site : 
                                <input type="text" name="adresse-site" placeholder="Adresse du site"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['SITE'] . '"';
                                        }
                                        elseif(isset($_COOKIE['COOKIE_USER_SITE']) && strcmp($_COOKIE['COOKIE_USER_SITE'], "") != 0) {
                                            echo 'value="' . $_COOKIE['COOKIE_USER_SITE'] . '"';
                                        }
                                    ?>
                                required/>
                            </div>
                        </div>
                    </div>
<!--                     Champs renseignés -->
                    <div class="little-box">
                        <div style="width : 60em; padding-bottom : 1em">
                            <div style="float : left; text-align : right; width : 25em">
                                Nom du responsable : 
                                <input type="text" name="responsable" placeholder="Nom du responsable"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['RESPONSABLE'] . '"';
                                        }
                                        elseif (isset($_COOKIE['COOKIE_MANAGER_NAME']) && strcmp($_COOKIE['COOKIE_CHEF_NAME'], "" != 0)) {
                                            echo 'value="' . $_COOKIE['COOKIE_MANAGER_NAME'] . '"';
                                        }
                                    ?>
                                required/>
                            </div>
                            <span style="float : right">
                                Adresse mail du responsable : 
                                <input type="email" name="responsable-mail" placeholder="Adresse mail du responsable"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['RESPONSABLE-MAIL'] . '"';
                                        }
                                        elseif(isset($_COOKIE['COOKIE_MANAGER_MAIL']) && strcmp($_COOKIE['COOKIE_CHEF_MAIL'], "") != 0) {
                                            echo 'value="' . $_COOKIE['COOKIE_MANAGER_MAIL'] . '"';
                                        }
                                    ?>
                                required/>
                            </span>
                        </div>
                    </div>

                </div>
                
            </div>
            
            
            <div id="besoins" class="big-box">
                <h2>Besoins informatiques et téléphoniques</h2>
                <div class="box">
                    
                    
                     <div class="little-box" style="padding-bottom : 5em">
                        <div style="width : 40em;">
                            Poste de travail : 
                            <span style="float : right">
                                <input type="radio" name="poste-travail" value="Oui" onClick="optional_field('posteDe');" required
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['POSTE-TRAVAIL'], "Oui") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                /> Oui </br>
                                <input type="radio" name="poste-travail" value="Non" onClick="require_field('posteDe');"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['POSTE-TRAVAIL'], "Non") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                /> 
                                Non - Reprend le poste de : <input type="text" name="posteDe" id="posteDe" placeholder="Nom de l'agent" 
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['POSTE-DE'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                    
                    <div class="little-box" style="padding-bottom : 3em">
                        <div style="width : 17.5em">
                            Téléphone : 
                            <span style="float : right">
                                <input type="radio" name="telephone" value="Oui" required
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['PHONE'], "Oui") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                /> Oui </br>
                                <input type="radio" name="telephone" value="Non"
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            if (strcmp($_SESSION['PHONE'], "Non") == 0){
                                                echo ' checked ';
                                            }
                                        }
                                    ?>
                                /> Non
                            </span>
                        </div>
                    </div>
                    
                    <div class="little-box" style="padding-bottom : 4em">
                        <div style="width : 720px">
                            Messagerie : 
                            <span style="float : right">
                                Adresse : <input type="email" name="email" placeholder="Adresse mail" 
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['MAIL'] . '"';
                                        }
                                        elseif(isset($_COOKIE['COOKIE_USER_MAIL']) && strcmp($_COOKIE['COOKIE_USER_MAIL'], "") != 0) {
                                            echo 'value="'. $_COOKIE['COOKIE_USER_MAIL'] . '"';
                                        }
                                    ?> 
                                required/></br> 
                                Alias : <input type="email" name="alias" style="float : right" placeholder="Alias" 
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['ALIAS'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                    
                    <div class="little-box">
                        <div  style="width : 720px">
                            Logiciels : 
                            <span style="float : right">
                                <input type="text" name="logiciels" placeholder="Logiciels" 
                                    <?php
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['LOGICIELS'] .'"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                    
                    <div class="little-box">
                        <div style="width : 720px">
                            Remarques : 
                            <span style="float : right">
                                <input type="text" name="remarques" placeholder="Remarques" 
                                    <?php 
                                        if (isset($_SESSION['modified_form'])){
                                            echo 'value="' . $_SESSION['REMARQUES'] . '"';
                                        }
                                    ?>
                                />
                            </span>
                        </div>
                    </div>
                </div>
            </div>
            <input type="submit" name="submit-button" value="Envoyer" class="submit-button"/>
        </form>
    </body>
    <script type="text/javascript">
        <?php
            if (isset($_SESSION['mail_sent'])){
                if ($_SESSION['mail_sent']){
                    echo 'document.getElementById("pageTitle").style.visibility = "hidden";';
                    echo 'document.getElementById("mvt").style.visibility = "hidden";';
                    // Afficher le message de confirmation de l'envoi de l'email
                    echo 'document.getElementById("body").innerHTML = "<h1>Un récapitulatif a été envoyé par mail à ' . $_POST['email'] . '</h1><br/>' .
                    '<h1>Une copie du récapitulatif vous a été envoyée</h1><br/><br/>' . '<a href=\"organigramme.php\">Retour à la page d\'accueil</a><br/>' .
                    '<a href=\"fiche-mouvement-de-personnel.php\">Remplir un autre formulaire</a><br/>' .
                    '<a href=\"#\" onClick=\"window.close();\">Fermer cette page</a><br/>' .
                    '<a href=\"login.php\">Déconnexion de ' . $_SESSION['login'] . '</a>";';
                    // Lorsque la ligne suivante est commentée, l'utilisateur ne peut envoyer qu'une seule fiche par session
                    unset($_SESSION['mail_sent']);
                }
            }
            else{
                echo 'document.getElementById("pageTitle").style.visibility = "visible";';
                echo 'document.getElementById("mvt").style.visibility = "visible";';
            }
            if (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") != 0){
                echo 'document.getElementById("pageTitle").style.visibility = "hidden";';
                echo 'document.getElementById("mvt").style.visibility = "hidden";';
                echo 'document.getElementById("body").innerHTML = "<h1>Une erreur inattendue est survenue, le formulaire n\'a pas pu être envoyé</h1><br/>' .
                '<a href=\"fiche-mouvement-de-personnel.php\">Réessayer</a>";';
                $_SESSION['mail_error'] = "";
            }
            elseif (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") == 0){
                echo 'document.getElementById("pageTitle").style.visibility = "visible";';
                echo 'document.getElementById("mvt").style.visibility = "visible";';
            }
        ?>
    </script>
</html>
