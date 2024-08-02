<?php
require_once('/var/www/CTIManager1.php');       //fichier cti

// Paramètres SQL
//
define("SQL_SERVER_HOST", "localhost");
define("SQL_SERVER_USER", "jeremy");
define("SQL_SERVER_USER_PWD", "alcoperat38");
define("SQL_SERVER_DB_NAME", "asterisk");

// Codes retours
//
define("STATUS_OK", 0);

define("ERROR_INVALID_PARAMETERS", 1);
define("ERROR_NO_PARAMETERS", 2);
define("ERROR_INVALID_PASSWORD", 11);
define("ERROR_DEST_NOT_EXIST", 12);
define("ERROR_CTI_NOT_EXIST", 13);
define("ERROR_NOT_CONNECTED", 14);
define("ERROR_NOT_CONNECTED", 15);

define("ERROR_UNKNOWN",1000);


// Definition de la classe smhAsteriskUser
//
class smhAsteriskUser {
        // Données membres
        //
        private $status;            // Status de l'objet
        private $lastMessage;       // Message d'erreur
        private $ctiConnection;     // Connexion à CTI
        
        private $userName;          // Utilisateur courant
        private $userPwd;
        private $userTel;

        //Constructeur
        //
        function __construct(){
                // Initialisation des données membres
                $this->userName = "";
                $this->userPwd = "";
                $this->userTel = "";
                $this->status = STATUS_OK;
                $this->lastMessage = "";
                $this->ctiConnection = null;
        }

        // Message d'erreur (ou pas ...)
        function getLastErrorMessage(){
            return $this->getLastErrorMessage;
        }

        // Deconnexion à CTI
        //
        function _disConnect(){
            if ($this->ctiConnection){
                delete($this->ctiConnection);
                $this->ctiConnection = null;
            }

            $this->userName = "";
            $this->userTel = "";
            $this->userPwd = "";
        }

        // L'utilisateur existe t'il (CTI ou pas) ?
        //
        function _existUser($userTel, $checkCTI = false)
        {
                $this->lastMessage = "";

                try{
                    $connectStr = "mysql:host=".SQL_SERVER_HOST.";dbname=".SQL_SERVER_DB_NAME.";charset=utf8";
                    $bdd = new PDO($connectStr, SQL_SERVER_USER, SQL_SERVER_USER_PWD);
                }
                catch (Exception $e){
                    $this->lastMessage = $e->getMessage();
                    return false;                        
                }
                
                
                if ($checkCTI){
                    // L'utilisateur est enregistré comme "CTI"
                    $requete = "SELECT user FROM tne_auth_cti WHERE user = ".$userTel;
                }
                else{
                    // L'utilisateur existe dans la BD
                    $requete = "SELECT extension FROM users WHERE extension = ".$userTel;
                }
                
                $reponse = $bdd->query($requete);
                
                // Il faut un utilisateur avec ce num. de tel.
                $count = mysql_num_rows($reponse);

                if ($count == 1){
                    // Le seul et le "bon"
                    return true;
                }

                if ($count > 1){
                    $this->lastMessage = "L'utilisateur ".$userTel." est présent ".$count." fois dans la base de données";
                    return true;
                }

                $this->lastMessage = "L'utilisateur ".$userTel." n'est pas présent dans la base de données";

            // Une erreur ...
            return false;
        }
                
        // Vérification du status cti
        //
        function _afficheStatus($ret){
                if ($this->ctiConnection){
                    echo "$ ret = ";
                    print_r ($ret);
                    echo "<br>";
                    echo "LASTREP = ";
                    echo $this->ctiConnection->__get('LASTREP');
                    echo "<br>";
                    echo "LASTREPDECODE = ";
                    echo $this->ctiConnection->__get('LASTREPDECODE');
                    echo "<br><br>";
                }
        }

        // Choix d'un utilisateur
        //
        function setUser($user , $userName , $pwd){
            // Si il y déja une connxion CTI, il faut la terminer
            _disConnect();
            
            // L'utilisateur doit exister dans la base CTI
            if (!_existUser($user, true)){
                return false;
            }

            // Mise à jour des données
            $this->userName = $userName;
            $this->userTel = $user;
            $this->userPwd = $pwd;
        
            // Connexion CTI
            $this->cti = new TNECTIManager("Cmd" , $this->userTel, $this->userPwd, '', '', 0, "sha256");
            /*
            $retSub = $this->cti->sendcommand("DECODE", "/Subscribe/$this->userTel/Ringing/notifierws/hjsdf867qkjshdv");
            if($retSub['status'] == 'OK'){
                    $this->status = STATUS_OK;
                    return true;
            }
            else if($retSub['value'] == '400'){
                    $this->PROPERTIES1['STATUS'] = ERROR_INVALID_PASSWORD;
            }
            else{
                    $this->PROPERTIES1['STATUS'] = ERROR_UNKNOWN;
            }
            return false;
            */
            return ($this->ctiConnexion!=null);
        }

        // Appel d'un destinataire
        //
        function call($userDest){
            $this->lastMessage = "";
            
            // Vérification des paramètres
            if (strlen($userDest) == 0){
                $this->status = ERROR_INVALID_PARAMETERS;
                return false; 
            }
            
            // Il faut être connecté
            if ($this->ctiConnection == null){
                $this->status = ERROR_NOT_CONNECTED;
                return false;
            }
            
            // Le destinataire doit exister
            if (!_existUser($userDest))
            {
                $this->status = ERROR_UNKNOWN_USER;
                return false;
            }
                
            // Tentative d'appel
            $ret=$this->ctiConnection->sendcommand("DECODE","/CallNA/$this->userTel/$userDest/$this->userName");
            // soit l'appel marche soit il rentre dans se code
            if($ret['status'] == 'OK'){
                $this->status = STATUS_OK;
                return true;                               
            }
            
            $this->status = ERROR_UNKNOWN;
            return false;
        }
}
?>
                                 