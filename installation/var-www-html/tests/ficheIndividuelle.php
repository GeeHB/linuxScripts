<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	ficheIndividuelle.php
// --
// --	Auteurs : Samar Abou-Jaoude & JHB
// --
// --	Date : 04/09/2017
// --
// --	Version : 2.0.1
// --
// --   Description : Affichage des informations sur l'agent courant
// --                L'utilisateur a la possiblité de modifier certaines valeurs et de les envoyer par mail
// --
// --   Appel : {serveur}/ficheIdividuelle.php
// --
// -----------------------------------------------------------------------------------------------------
    session_start();
    
    // Si la session a expiré ou si l'utilisateur n'est pas connecté
    if (!isset($_SESSION['connected'])){
        echo '<script type="text/javascript">alert("Vous devez être connecté(e) pour signaler une erreur sur votre fiche de profil");';
        echo 'window.location.replace(\'login.php\');</script>';
        exit();
    }
    
    // On reconnait l'utilisateur en tant que connecté
    $_SESSION['connected'] = 1;

    // récupération des dépendances
    require_once("sharedConsts.php");
    require_once('ldapConnection.php');
    require_once('PHPMailer/PHPMailerAutoload.php');
    require_once('PHPMailer/class.phpmailer.php');

    // On teste l'existance de la variable correspondant au premier input
    // Si cette variable a une valeur, cela signifie que le formulaire a été envoyé
    // Dans ce cas on peut commencer l'écriture du mail
    if (isset($_POST['nom-prenom'])){
    
        $_SESSION['modified'] = 1;
        
        // Faire une liste des destinataires : DOSI, utilisateur etc
        $destinataires = array('jhb@saintmartindheres.fr');
    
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
        // Pas de debug
        $mail->SMTPDebug = 0;
        // Nom de l'hébergeur
        $mail->Host = 'smtp.saintmartindheres.fr';
        $mail->SMTPAuth  = false;
        //$mail->Port = 25; // Par défaut
        $mail->Port = 25;
        // Modifier l'encodage du mail
        $mail->CharSet = "utf-8";
        // Mail au format html
        $mail->IsHTML(true);
        // Expéditeur
        $mail->SetFrom('correction-fiche-profil@saintmartindheres.fr', 'Administration');
        // Destinataire
        $mail->AddAddress($_POST['email'], $_POST['nom-prenom']);
        // Ajouter une liste de destinataires en copie carbone
        foreach ($destinataires as $address){
            $mail->AddCC($address, "Administration");
        }
        
        // Objet du mail
        $mail->Subject = '[Correction d\'une fiche individuelle] - ' . $_POST['nom-prenom'];
        
        // Message au format HTML
        $msg_HTML = '<h1 style="text-align: center; font-size: 30px"><strong>Fiche de profil</strong></h1>';
        $msg_HTML.= '<h2 style="text-align: center; font-size: 24px">' . $_POST['nom-prenom'] . '</h2><br/><br/><div style="margin-left : 30px; font-size : 20px">';
        $_SESSION['USER_NAME'] = $_POST['nom-prenom'];
        if (isset($_POST['telephone']) && strcmp($_POST['telephone'], "") != 0){
            $msg_HTML.= '<strong>Téléphone</strong> : ' . $_POST['telephone'] .'<br/>';
            $_SESSION['USER_PHONE'] = $_POST['telephone'];
        }
        $msg_HTML.= '<strong>Adresse email</strong> : ' . $_POST['email'] . '<br/>';
        $_SESSION['USER_MAIL'] = $_POST['email'];
        if (isset($_POST['fax']) && strcmp($_POST['fax'], "") != 0){
            $msg_HTML.= '<strong>Fax</strong> : ' . $_POST['fax'] . '<br/>';
            $_SESSION['USER_FAX'] = $_POST['fax'];
        }
        $msg_HTML.= '<div style="margin-left : 30px; font-size : 20px">';
        if (isset($_POST['titre']) && strcmp($_POST['titre'], "") != 0){
            $msg_HTML.= '<strong>Titre</strong> : ' . $_POST['titre'] . '<br/>';
            $_SESSION['USER_GRADE'] = $_POST['titre'];
        }
        if (isset($_POST['responsable']) && strcmp($_POST['responsable'], "") != 0){
            $msg_HTML.= '<strong>Responsable</strong> : ' . $_POST['responsable'] . '<br/>';
            $_SESSION['CHEF_NAME'] = $_POST['responsable'];
        }
        $msg_HTML.= '<strong>Direction</strong> : ' . $_POST['direction'] . '<br/>';
        $_SESSION['USER_DIRECTION'] = $_POST['direction'];
        $msg_HTML.= '<strong>Service</strong> : ' . $_POST['service'] . '<br/>';
        $_SESSION['USER_SERVICE'] = $_POST['service'];
        $msg_HTML.= '<strong>Poste</strong> : ' . $_POST['poste'] . '<br/>';
        $_SESSION['USER_POSTE'] = $_POST['poste'];
        if (isset($_POST['description']) && strcmp($_POST['description'], "") != 0){
            $msg_HTML.= '<strong>Description de poste</strong> : ' . $_POST['description'] . '<br/>';
            $_SESSION['USER_DESCRIPTION'] = $_POST['description'];
        }
        $msg_HTML.= '</div>';        
        
        // Enregistrement du message au format HTML
        $mail->MsgHTML($msg_HTML);
        // Le message d'erreur est à la base une chaîne vide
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
                $erreur.= "Erreur lors du transfert de la photo de profil ";
            }
            // Si le message d'erreur est resté vide
            if (strcmp($erreur, "") == 0){
                $mail->AddAttachment($_FILES['image']['tmp_name'], $_FILES['image']['name']);
                $_SESSION['USER_PHOTO'] = $_FILES['image']['name'];
            }
            // Mail non-envoyé
            else{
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
                $_SESSION['mail_error'] = $mail->ErrorInfo;
            }
         }
    }
    else
    {
        // Récupération des DN de tous les managers "actifs"
        //
        $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
        $retList = array();
        $managers = array();
        
        if ($dataServer->connect()){           
            // Recherche des agents ayant un manager
            $baseFilter="(&(objectClass=person)(manager=*)(uid=";
            $attributes = array("manager");

            $a = ord('a'); // La lettre 'a'

            $count = 0;
            while ($count<26)
            {
                $filter = $baseFilter.chr($a + $count)."*))";
                $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
                $datas = $dataServer->getEntries($searchRes);

                for($index=0; $index<$datas["count"]; $index++)
                {
                    // Extraction de l'uid
                    $dn = $datas[$index]["manager"][0];
                    $pos = strpos($dn,",");
                    array_push($retList, substr($dn, 4, $pos - 4));   
                }

                // Lettre suivante
                $count++;
            }

            // Retrait des doublons
            $uids = array_unique($retList);

            // Recherche des prénoms et noms des managers ...
            $baseFilter="(&(objectClass=person)(uid=";
            $attributes = array("sn","givenName");

            foreach($uids as $uid)
            {
                // Pour chaque manager je retire son nom et son prénom
                $filter = $baseFilter.$uid."))";

                $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
                $datas = $dataServer->getEntries($searchRes);
                
                if ($datas["count"]==1 && array_key_exists("sn", $datas[0]) && array_key_exists("givenname", $datas[0]))
                {
                    // [nom maj]  => {[prénom], [nom]}
                    $managers[strtoupper($datas[0]["sn"][0])] = array($datas[0]["givenname"][0], $datas[0]["sn"][0]);
                }
            }

            // Classement alphabétique sur la base du nom (en majuscules)
            ksort($managers);

            // Liste des directions
            // Recherche des ou ayants "Direction" dans leur description
            $baseFilter="(&(objectClass=organizationalUnit)(description=Direction*)(!(ou=Administration)))";
            $attributes = array("description");
            $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $baseFilter, $attributes);
            $datas = $dataServer->getEntries($searchRes);
            for($index=0; $index<$datas["count"]; $index++)
            {
                // Extraction de l'uid
                $dn = $datas[$index]["dn"];
                $dirList[$datas[$index]["description"][0]] = $dn;   
            }

            // Tri ...
            ksort($dirList);
        }
    }
?>


<!DOCTYPE html>
<html>
    <head>
        <title>Fiche individuelle</title>
        <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
        <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
        <link rel="stylesheet" type="text/css" href="ldap2dir/css/ficheIndividuelle.css" />
        <script src="https://ajax.googleapis.com/ajax/libs/jquery/3.2.1/jquery.min.js"></script>
        <script src="https://maxcdn.bootstrapcdn.com/bootstrap/3.3.7/js/bootstrap.min.js"></script>
        
    </head>


    <body class="container-fluid" id="body">

        <h3 id="pageTitle">Fiche individuelle</h1>
        
<!--    Faire une copie des cookies existants et les modifier en fonction des inputs de l'utilisateur
        Si une erreur survient avant l'envoi du formulaire, la page est rechargée avec les nouvelles valeurs des cookies -->
        
        <form id="profil" name="formulaire" method="post" action="<?php echo PAGE_FICHE_INDIVIDUELLE;?>" enctype="multipart/form-data">
            <div class="containerFicheIndividuelle">
                <div class="chip">
                <img src="<?php echo PHOTOS_PATH.'/'; if (isset($_COOKIE['COOKIE_USER_PHOTO'])){ echo $_COOKIE['COOKIE_USER_PHOTO'];} else {echo PHOTOS_DEFAULT;}?>" width="96" height="96">
                <b><?php echo $_COOKIE['COOKIE_USER_NAME'];?></b>
                </div>
                <input type="hidden" name="MAX_FILE_SIZE" value="12345" />
                Photo&nbsp;:&nbsp;
                <input type="file" name="image" id="image"/>
                <br><br>
                
                <div class="columnLeft" id="ColonnneGauche">
                    <label for="prenom">Prénom</label>
                    <input type="text" id="prenom" name="prenom" placeholder="Entrez votre prénom" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_FIRST_NAME'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_FIRST_NAME'] . '"';
                            }
                        ?>
                        >

                    <label for="titre">Titre</label>
                    <input type="text" id="titre" name="titre"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_GRADE'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_GRADE'] . '"';
                            }
                        ?>
                        >
            
                    <label for="direction">Direction</label>
                    <select id="direction" placeholder="Choisissez votre direction">
                        <?php
                            $myDirection = "";
                            if (isset($_SESSION['modified'])){
                                $myDirection = $_SESSION['USER_DIRECTION'];
                            }
                            else {
                                $myDirection =  $_COOKIE['COOKIE_USER_DIRECTION'];
                            }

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

                <div class="columnRight" id="ColonnneDroite">
                    <label for="nom">Nom</label>
                    <input type="text" id="nom" name="nom" placeholder="Entrez votre nom" required
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_SURNAME'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_SURNAME'] . '"';
                            }
                        ?>
                        >

                    <label for="description">Description du poste</label>
                    <input type="text" id="description" name="description"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_DESCRIPTION'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_DESCRIPTION'] . '"';
                            }
                        ?>
                        >

                    <label for="service">Service</label>
                    <input type="text" id="service" name="service"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_SERVICE'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_SERVICE'] . '"';
                            }
                        ?>
                        >
                </div>

                <div class="fullscreen">
                    <label for="responsable">Responsable</label>
                    <select id="responsable" placeholder="Nom du supérieur hiérarchique">
                    <?php
                            $myChief = "";
                            if (isset($_SESSION['modified'])){
                                $myChief = $_SESSION['CHEF_NAME'];
                            }
                            else{
                                $myChief = $_COOKIE['COOKIE_MANAGER_NAME'];
                            }

                            // Rempliisage de la liste
                            foreach($managers as $name=>$values)
                            {
                                $line = $values[0]." ".$values[1];
                                echo "<option value=\"".$line."\"";
                                if ($line == $myChief){
                                    echo " selected ";
                                }

                                echo ">".$line."</option>\n";
                            }
                    ?>
                    >
                    </select>
                </div>

                <div class="columnLeft" id="ColonnneGauche2">
                    <label for="telephone">Téléphone</label>
                    <input type="text" id="telephone" name="telephone"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_PHONE'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_PHONE'] . '"';
                            }
                        ?>
                        >
                    
                    <label for="email">Adresse mail</label>
                    <input type="text" id="email" name="email"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_MAIL'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_MAIL'] . '"';
                            }
                        ?>
                        >
                </div>

                <div class="columnRight" id="ColonnneDroite2">
                        
                    <label for="fax">Fax</label>
                    <input type="text" id="fax" name="fax"
                        <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_FAX'] . '"';
                            }
                            else {
                                echo 'value="' . $_COOKIE['COOKIE_USER_FAX'] . '"';
                            }
                        ?>
                        >
                </div>
                
                <div class="fullscreen">
                    <label for="remarque">Remarques</label>
                    <textarea id="remarques" name="remarques" placeholder="Remarques diverses..." style="height:200px">                <?php
                            if (isset($_SESSION['modified'])){
                                echo 'value="' . $_SESSION['USER_REMARQUES'] . '"';
                            }
                        ?>
                    </textarea>

                    <input type="submit" value="Modifier" class="submit-button"/>
                </div>
            </div>
                
        </form>
    </body>
    <script type="text/javascript">
        <?php
            if (isset($_SESSION['mail_sent'])){
                // si le mail a été envoyé
                if ($_SESSION['mail_sent']){
                    // on cache le formulaire
                    echo 'document.getElementById("pageTitle").style.visibility = "hidden";';
                    echo 'document.getElementById("profil").style.visibility = "hidden";';
                    // on affiche le message de confirmation de l'envoi du mail
                    echo 'document.getElementById("body").innerHTML = "<h1>Un récapitulatif a été envoyé par mail à ' . $_POST['email'] . '</h1><br/>' .
                    '<h1>Une copie du récapitulatif vous a été envoyée</h1><br/><br/>' . '<a href=\"organigramme.php\">Retour à la page d\'accueil</a><br/>' .
                    '<a href=\"erreur-profil.php\">Remplir un autre formulaire</a><br/>' .
                    '<a href=\"#\" onClick=\"window.close();\">Fermer cette page</a><br/>' .
                    '<a href=\"login.php\">Déconnexion de ' . $_SESSION['login'] . '</a>";';
                    // Lorsque la ligne suivante est commentée, l'utilisateur ne peut envoyer qu'une seule fiche par session
                    unset($_SESSION['mail_sent']);
                }
            }
            else{
                // si la variable $_SESSION['mail_sent'] n'existe pas
                // cela veut dire que l'on vient d'arriver sur la page
                // ou que l'on veut envoyer un nouveau formulaire
                // On affiche donc le formulaire
                echo 'document.getElementById("pageTitle").style.visibility = "visible";';
                echo 'document.getElementById("profil").style.visibility = "visible";';
            }
            if (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") != 0){
                // si une erreur survient lors de l'envoi du mail
                // on propose à l'utilisateur de renvoyer le formulaire
                // normalement les données saisies précédemment sont enregistrées dans des variables de session
                echo 'document.getElementById("pageTitle").style.visibility = "hidden";';
                echo 'document.getElementById("profil").style.visibility = "hidden";';
                echo 'document.getElementById("body").innerHTML = "<h1>Une erreur inattendue est survenue, le formulaire n\'a pas pu être envoyé</h1><br/>' .
                '<a href=\"erreur-profil.php\">Réessayer</a>";';
                $_SESSION['mail_error'] = "";
            }
            elseif (isset($_SESSION['mail_error']) && strcmp($_SESSION['mail_error'], "") == 0){
                // dans le cas où l'on n'a pas d'erreurs d'envoi du mail
                // on affiche le formulaire normalement
                // (la page vient d'être chargée)
                echo 'document.getElementById("pageTitle").style.visibility = "visible";';
                echo 'document.getElementById("profil").style.visibility = "visible";';
            }
            if (isset($_SESSION['PJ_error']) && strcmp($_SESSION['PJ_error'], "") != 0){
                // dans le cas où une erreur de pièce jointe survient
                // on propose à l'utilisateur de renvoyer son formulaire avec les données déjà saisies
                echo 'document.getElementById("pageTitle").style.visibility = "hidden";';
                echo 'document.getElementById("profil").style.visibility = "hidden";';
                echo 'document.getElementById("body").innerHTML = "<h1>Le mail n\'a pas pu être envoyé car la pièce jointe ne respecte pas certaines conventions</h1><br/>' .
                '<a href=\"erreur-profil.php\">Réessayer</a>";';
                $_SESSION['PJ_error'] = "";
            }
            else{
                // sinon l'utilisateur vient d'arriver sur la page, on se contente d'afficher le formulaire
                echo 'document.getElementById("pageTitle").style.visibility = "visible";';
                echo 'document.getElementById("profil").style.visibility = "visible";';
            }
        ?>

    </script>
</html>
