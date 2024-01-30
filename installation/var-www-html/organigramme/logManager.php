<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   logManager.php
// --
// --	Auteur :    JHB
// --
// --	Date :      08/02/2018
// --
// --	Version :   1.2.2
// --
// --   Description :   Objet logManager pour la gestion des logs
// --
// -----------------------------------------------------------------------------------------------------

//
//  Fonctions
//

// Message de logs complet
//
function logMessage($message, $outputFile){
    if (strlen($message) !==0 ){
        // Date et heure
        $fullMessage=date("Y-m-d-H:i:s ").$message."\n";

        // Message
        error_log($fullMessage, 3, $outputFile);        
    }
}

// Un message d'erreur
//
function logError($errorMessage){
    logMessage($errorMessage, LOG_ERROR);
}

// Un log d'information
//
function logInf($message){
    logMessage($message, LOG_INF);
}
function logInfo($message){
    logMessage($message, LOG_INF);
}

//
// Définition de l'objet logManager
//
class logManager{
    // Construction
    //
    function __construct($appName, $logFolder, $logFile, $appVersion = null, $errorFile = null, $logAll = true){
        
        // Copie des paramètres
        $this->applicationName_ = $appName;
        
        // Le dossier se termine par "/" ?
        $len = strlen($logFolder);
        if (0 === $len || false === $len){
            $Folder = "/var/log/";     // Par défaut
        }else{
            $Folder = $logFolder;

            $pos = strrpos($Folder, "/");
            if ($pos != $len){
                $Folder=$Folder."/";
            }
        }

        $this->logFile_ = $Folder.$logFile;
        $this->logAll_ = $logAll;
        
        if ($errorFile == null){
            $this->errorFile_ = $Folder."erreur.log";
        }else{
            $this->errorFile_ = $Folder.$errorFile;
        }

        // Message de lancement
        if (true == $this->logAll_){
            if ($appVersion !== null){
                $this->add("Lancement - Version $appVersion");
            }else{
                $this->add("Lancement");
            }
        }
    }
   
    // Destruction
    //
    function __destruct(){
        // Fermeture du fichier
        if (true == $this->logAll_){
            $this->add("Fermeture");
        }
    }

    // Ajout d'une ligne
    function add($message, $error = false){
        if ($this->isValid() && strlen($message) !==0 ){
            // Début de la ligne
            if (strlen($this->applicationName_)>0){
                $fullMessage=date("Y-m-d H:i:s")." [$this->applicationName_] ";
            }
    
            // Ecriture du message
            if ($error && $this->errorFile_!=null){
                // Une ligne dans le fichier des erreurs
                $fullMessage=$fullMessage."$message\n";
                error_log($fullMessage, 3, $this->errorFile_);
            }else{
                if ($error){
                    $fullMessage=$fullMessage." - Err - ";
                }
                $fullMessage=$fullMessage." $message\n";
                error_log($fullMessage, 3, $this->logFile_);
            }
        }
    }
    
    function log($message){
        return $this->add($message);
    }

    function error($message){
        return $this->add($message, true);
    }

    // Les paramètres sont-ils valides ?
    function isValid(){
        /*
        if ($this->logFile_ == null || 
            strlen($this->applicationName_)==0){*/
        if ($this->logFile_ == null){
            return false;
        }

        // oui
        return true;
    }

    // Données membres privées
    //
    protected $applicationName_;
    protected $logFile_;
    protected $errorFile_;
    protected $logAll_;
}
?>
