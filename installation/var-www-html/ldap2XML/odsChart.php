<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	odsChart.php
// --
// --	Auteur :    JHB
// --
// --	Date :      11/10/2017
// --
// --	Version :   1.0.2
// --
// --   Description : Génération d'un organigramme au format ODS
// --
// --
// --	Appel	:	{serveur}/ldap2XML/odsChart.php?dirname={nom complet de la direction}
// --               &filename={nom court du fichier à générer}
// --               [&showAllManagers={0/1 ajout des managers même si hors de la direction}]
// --               [&showDetails={0/1 ajout du nombre d'agents encadrés directement et indirectement}]
// --               [&email={adresse de destinaiton pour le fichier si non renseigné envoi par HTTP}]
// --
// -----------------------------------------------------------------------------------------------------

require_once('ldap2XMLConsts.php');

// Vérificaiton des paramètres
//
if (isset($_GET[CMD_DIRECTION_NAME]) && isset($_GET[CMD_OUTPUT_FILE_NAME])){
    
    $dirName = $_GET[CMD_DIRECTION_NAME];
    $fileName = $_GET[CMD_OUTPUT_FILE_NAME];
    $pos=strpos($fileName,".");
    if ($pos!=false){
        $fileName=substr($fileName,0,$pos);
    }

    // Affichage des managers hors de la direction ?
    if (isset($_GET[CMD_SHOW_ALL_MANAGERS]) && $_GET[CMD_SHOW_ALL_MANAGERS]==1){
        $showAllManagers="oui";
    }
    else{
        $showAllManagers="non";
    }

    // Affichage du nombre d'agents encadrés
    if (isset($_GET[CMD_SHOW_DETAILS]) && $_GET[CMD_SHOW_DETAILS]==1){
        $showDetails="oui";
    }
    else{
        $showDetails="non";
    }

    // Un onglet par direction
    if (isset($_GET[CMD_MULTIPLE_TABS]) && $_GET[CMD_MULTIPLE_TABS]==1){
        $multipleTabs="oui";
    }
    else{
        $multipleTabs="non";
    }

    // Envoi par mail ?
    if (isset($_GET[CMD_DEST_EMAIL])){
        $destEmail=$_GET[CMD_DEST_EMAIL];
    }
    else{
        $destEmail="";
    }

    if (defined("DEBUG_MODE")){
        echo "Nom de la direction : ".$dirName."</br>";
        echo "Fichier : ".$fileName."</br>";

        if (0 == strcmp($showAllManagers,"oui")){
            echo "Affichage de tous les managers</br>";
        }

        if (0 == strcmp($showDetails,"oui")){
            echo "Affichage du nombre d'agents encadrés</br>";
        }

        if (0 == strcmp($multipleTabs,"oui")){
            echo "Un onglet par direction</br>";
        }

        if (strlen($destEmail) > 0){
            echo "Envoi par mail à : ".$destEmail."</br>";
        }
        else{
            echo "Envoi direct du fichier</br>";
        }
    }

    // Ouverture du template
    if (strlen($destEmail) > 0){
        $templateName = TEMPLATE_WITH_MAIL_FILENAME;
    }
    else{
        $templateName = TEMPLATE_FILENAME;
    }
    $inputFile = fopen($templateName, "r");
    if ($inputFile === false){
        echo "Erreur sur le fichier modèle";
    }
    else{
        // lecture de tout le fichier dans un buffer
        $buffer = fread($inputFile, filesize($templateName));

        // dans tous les cas je peux fermer le fichier
        fclose($inputFile);

        if ($buffer != false)
        {
            // Remplacement des tokens
            $search=array("{dirname}","{filename}","{showallmanagers}", "{showdetails}");
            $replace = array();
            array_push($replace, $dirName);
            array_push($replace, $fileName);
            array_push($replace, $showAllManagers);
            array_push($replace, $showDetails);

            // Ajout du mail ?
            if (strlen($destEmail) > 0){
                array_push($search, "{destemail}");
                array_push($replace ,$destEmail);
            }

            $content = str_replace($search, $replace, $buffer);

            // Génération du fichier de sortie
            $outputFile = fopen("./outputs/output".date('Ymd-His').".xml","w");
            if ($outputFile === false){
                echo "Erreur lors de la création du fichier XML";
            }
            else{
                fwrite($outputFile, $content);
                fclose($outputFile);

                // Appel de ldap2File
                //pcntl_exec
                
                // Retour de la réponse
            }
        }
    }
}
else{
    // Les paramètres étaient obligatoires ...
    echo "Paramètres invalides";
}

?>  