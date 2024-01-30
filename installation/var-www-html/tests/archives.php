<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   archives.php
// --
// --	Auteur :    JHB
// --
// --	Date :      21/11/2017
// --
// --	Version :   1.2.1
// --
// --   Description : Correction d'un fichier au format CSV pour les archives
// --
// --                   chaque ligne du fichier contient les informations suivantes :
// --
// --                   {Num},{Date},{Nom},{adresse},{localisation},{nature des travaux}
// --
// --	Appel	:	{serveur}/tests/archives.php?src={fichier csv}&col={indice de la colonne à corriger base 1}
// --                                            &sep={caractère utilisé comme séparateur de colonnes}
// --    
// --   Exemple :   http://10.33.13.14/tests/archives.php?src=/home/jhb/Bureau/rh.csv&col=4&sep=;       => une seule colonne
// --
// --               http://10.33.13.14/tests/archives.php?src=/home/jhb/Bureau/rh.csv&col=4-6-8&sep=;   => 3 colonnes
// --    
// -----------------------------------------------------------------------------------------------------

//
//  Constantes
//

// Séparateurs pour les dates
// le premier est celui utilisé par défaut
define("KNOWN_SEPS" , "/-.");

// Lignes de commandes
//
define("CMD_SOURCE","src");

define("CMD_COL","col");
define("DEF_COL", 2);

define("CMD_SEP","sep");        // Car. utilisé comme séparateur de colonnes
define("DEF_SEP",",");          // Séparateur par défaut

// Mise au format d'une date
//
function cleanSingleDate($inDate, $lineID, $colID){
    // Au minimum ...
    $len = strlen($inDate);
    if ($len < 2){
        return "";
    }

    /*
    if ($lineID == 3968){
        echo "***$inDate***";
    }
    */

    // Par défaut on est le 1 janvier 2017
    $jour = 1;
    $mois = 1;
    $annee = 2017;

    // Que l'année ou une erreur ?
    if ($len<=4){
        $annee = intval($inDate);

        if ($annee == 0){
            return "";
        }
    }
    else{
        
        // Quel est le séparateur ?
        //
        $sep="";
        for ($index=0;0===strlen($sep)&&$index<strlen(KNOWN_SEPS);$index++){
            $pos=strpos($inDate, KNOWN_SEPS[$index]);
            if ($pos !== false){
                $sep = KNOWN_SEPS[$index];
            }
        }
            
        if (strlen($sep)==0){
            echo "<b>Erreur</b> - Li:.$lineID-Co:$colID - Séparateur de date inconnu $inDate</br>";
            return $inDate;
        }

        // Le jour
        $jour = intval(substr($inDate, 0, $pos));

        // Le mois
        $from = $pos+1;
        $pos = strpos($inDate, $sep, $from);
        if ($pos === false){
            // La date est au format mm/aa
            $mois = $jour;
            $jour = 1;
            $annee = intval(substr($inDate, $from));
        }else{
            //$mois = intval(substr($inDate, $from, $pos - $from));
            $mois=substr($inDate, $from, $pos - $from); // On verra pour une converion num. plus tard
            $annee = intval(substr($inDate, $pos+1));
        }
    }

    // Vérification des valeurs
    //
    
    // le jour
    if ($jour<=0 || $jour>31){
        $jour = 1;
    }

    // le mois
    if (is_numeric($mois)){
        $mois=intval($mois);
        if ($mois<=0 || $mois>12){
            $mois = 1;
        }
    }else{
        // Au format alpha ...
        $strMois = strtolower($mois);
        setlocale(LC_CTYPE, 'fr_FR.UTF-8');
        $strMois = iconv('UTF-8', 'ASCII//TRANSLIT//IGNORE', $strMois);
        switch ($strMois){
            case "janvier":
            case "janv.":
                $mois=1;
                break;

            case "fevrier":
            case "fev.":
            case "fvr.":
                $mois=2;
                break;

            case "mars":
                $mois=3;
                break;

            case "avril":
            case "avr.":
                $mois=4;
                break;

            case "mai":
                $mois=5;
                break;

            case "juin":
                $mois=6;
                break;

            case "juillet":
            case "juil.":
                $mois=7;
                break;

            case "aout":
            case "aot":
                $mois=8;
                break;

            case "septembre":
            case "sept.":
                $mois=9;
                break;

            case "octobre":
            case "oct.":
                $mois=10;
                break;

            case "novembre":
            case "nov.":
                $mois=11;
                break;

            case "decembre":
            case "dc.":
            case "dec.":
                $mois=12;
                break;

            default:
                // Erreur
                $mois=0;
                break;
        }
    }

    if ($mois==0){
        echo "<b>Erreur</b> - Li:.$lineID-Co:$colID - Format de date inconnu $inDate</br>";
        return $inDate;
    }

    // L'année
    if ($annee<0 /*|| $annee > 2017*/){
        $annee = 0;
    }
    if ($annee < 100){
        if ($annee<17){
            $annee = 2000 + $annee;
        }else{
            $annee = 1900 + $annee;
        }
    }
    
    // Retour de la date reformatée en utilisant le premier séparateur
    $defSep = KNOWN_SEPS[0];
    /*
    $ret = sprintf("%d$defSep%d$defSep%d", $jour, $mois, $annee);
    echo $ret."</br>";
    return $ret;
    */
    return sprintf("%02d$defSep%02d$defSep%d", $jour, $mois, $annee);
}

// Plusieurs dates ...
function cleanDate($inDate, $lineID, $colID){
    if (strlen($inDate)==0){
        return $inDate;
    }

    // On découpe les dates
    $dates = preg_split('/ /', $inDate, -1);

    if (count($dates) == 1){
        return cleanSingleDate($inDate, $lineID, $colID);
    }

    $outDate="";
    for ($index=0;$index<count($dates);$index++){
        $ret = cleanSingleDate($dates[$index],$lineID,$colID);
        if (strlen($ret)>0){
            $outDate=$outDate." ".$ret;
        }
    }
    return $outDate;
}

//
//  Point d'entrée
//

// Récupération du nom du fichier
if (isset($_GET[CMD_SOURCE])){
    $fileName = $_GET[CMD_SOURCE];
}else{
    echo "Erreur - Mauvaise ligne de commande</br>";
    exit;
}

// Colonne(s) à modifier
$colNumbers = array();
if (isset($_GET[CMD_COL])){
    $value = $_GET[CMD_COL]."-";
    
    $from=0;
    $to = strpos($value, "-", $from);

    while ($to !== false){
        $col=substr($value, $from, $to - $from);
        $index = intval($col) - 1;
        array_push($colNumbers,$index);
        
        $from = $to+1;
        $to = strpos($value, "-", $from);
    }

}else{
    array_push($colNumbers,DEF_COL - 1);     // Une seule colonne par défaut
}

// Séparateur de valeur
if (isset($_GET[CMD_SEP])){
    $colSep = $_GET[CMD_SEP];
    //echo "Séparateur : $colSep</br>";
}else{
    $colSep = DEF_SEP;
}

// Le fichier doit exister
$fileSrc = fopen($fileName, "r");
if ($fileSrc === false){
    echo "Erreur - Impossible d'ouvrir le fichier $fileName</br>";
    exit;
}

// Un fichier destination "copie" doit être crée
//
$pos = strrpos($fileName, "/");
if ($pos === false){
    $destName="jhb-".$fileName;
}else{
    $destName=substr($fileName, 0, $pos+1)."jhb-".substr($fileName, $pos+1);
}
$fileDest=fopen($destName, "w+");
if ($fileDest === false){
    echo "Erreur - Impossible de créer le fichier $destName</br>";
    exit;
}

//
// Lecture du fichier
//

// Ligne d'entête ...
$line = fgetcsv($fileSrc, 0, $colSep);
fputcsv($fileDest, $line, $colSep);

// ... le lignes suivante
$lineID=1;
$colCount = count($colNumbers); // Nombre de colonnes à analyser
while (($line = fgetcsv($fileSrc, 0, $colSep)) !== FALSE) {
    $num = count($line);
    
    if ($num>=$colNumber){
        
        // Mes colonnes à corriger
        for ($index=0; $index<$colCount; $index++){
            // (Re)formatage de la date
            $inDate = $line[$colNumbers[$index]];
            $outDate = cleanDate($inDate, $lineID+1, $colNumbers[$index]+1);
            $line[$colNumbers[$index]] = $outDate;   // Valeur corrigée
        }
        
        //echo "$lineID - $lineDate - $outDate</br>";

        // Ajout de la ligne au fichier de sortie ...
        fputcsv($fileDest, $line, $colSep);
    }else{
        echo "Erreur - Le format de la ligne #".($lineID+1)." est incorrect - $num colonne(s) vue(s)</br>";
    }
    $lineID++;
}

// Fermetures ...
fclose($fileSrc);
fclose($fileDest);

echo "</br><b>$lineID lignes lues</b></br>";
?>  