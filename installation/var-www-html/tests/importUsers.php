<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   importUsers.php
// --
// --	Auteur :    JHB
// --
// --	Date :      27/11/2017
// --
// --	Version :   1.1.1
// --
// --   Description : Création d'utilisateurs à partir d'un fichier CSV
// --
// --                   chaque ligne du fichier contient les informations sur un utilisateur :
// --
// --                   {prénom},{nom},{num. d'abonné},{adresse mail},{date de naissance}
// --
// --	Appel	:	{serveur}/tests/importUsers.php?src={fichier csv}&header={0/1}
// --    
// -----------------------------------------------------------------------------------------------------

//
//  Constantes
//

define("VALUE_SEP",",");        // Séparateur de valeurs dans le fichier CSV
define("VALUE_MIN",5);          // Nombre minimal de valeur(s) par ligne

// Serveur LDAP
//
define("LDAP_DATA_HOST", "10.33.13.14");
//define("LDAP_DATA_BASE_DN", "ou=Users,dc=smh,dc=fr");
define("LDAP_DATA_BASE_ACCOUNTS_OU", "ou=Accounts,ou=Users,dc=smh,dc=fr");   // Là ou seront crées les comptes

// Compte PFSense
define("LDAP_DATA_PFSENSE_OU", "ou=PFSense,ou=Accounts,ou=Users,dc=smh,dc=fr");         // Container du compte PFSense
define("LDAP_DATA_PFSENSE_ACCOUNT", "PFSENSE");
define("LDAP_DATA_PFSENSE_PWD", "Capucine");


// Compte "admin" avec des droits d'ajout/modification
define("LDAP_DATA_ADMIN_DN", "cn=admin,dc=smh,dc=fr");	// Utlisateur qui va créer les comptes
define("LDAP_DATA_ADMIN_PWD", "Zita");

// Lignes de commandes
//
define("CMD_SOURCE","src");
define("CMD_HEADER","header");

//
//  Code
//

// Utilitaire pour les gestion des connections LDAP
require('ldapConnection.php');	

//
// Un utilisateur
//

class ldapUser
{
    // Construction
    function __construct($connection){
        // Initalisation des données membres
        $this->connection_ = $connection;
        $this->baseDN_ = LDAP_DATA_BASE_ACCOUNTS_OU;
        $this->adminAccount_=false; // Compte "normal" 
        
        $this->firstName_ = "";
        $this->name_="";
        $this->mail_="";    
        $this->uid_="";
        $this->pwd_="";
    }
   
    // Destruction
    function __destruct (){}

    // Creation de l'administrateur
    function createAdmin($name, $pwd){
        if (strlen($name)==0 || strlen($pwd) == 0){
            return false;
        }

        $this->adminAccount_ = true;
        $this->baseDN_ = LDAP_DATA_PFSENSE_OU;

        // Nom = Prenom = uid
        $this->firstName_ = $this->name_ = $this->uid_ = $name;

        // Le mot de passe
        $this->pwd_ = $this->_hashPassword($pwd);

        // Existe t'il déja ?
        if ($this->exists()){
            return true;
        }

        // Tentaive de création du compte
        return $this->create();
    }

    // Accès
    function setBaseDN($dn){
        $this->baseDN_ = $dn;
    }
    function setfName($fname){
        $this->firstName_ = $fname;
    }
    function setName($name){
        $this->name_ = $name;
    }
    function setMail($mail){
        $this->mail_ = $mail;
    }
    function setID($ID){
        $len=strlen($ID);
        if ($len==0){
            return false;
        }
        $this->uid_ = $ID;
        // Nettoyage si nécessaire
        $from = $to = false;
        if (0 === strpos($this->uid_,"*")){
            $from = 0;
        }
        if (($len-1) === strrpos($this->uid_,"*")){
            $to = $len-1;
        }
        if ($from !== false){
            $this->uid_ = substr($this->uid_, $to - $from + 1);
        }
    }
    function getUID(){
        return $this->uid_;
    }
    function setBirthDate($date){
        // Est ce bien une date au format {jj}/{mm}/{yyyy} ?
        $len = strlen($date);
        $pos=strrpos($date,"/");
        if ($len<10 || $pos === false){
            return false;   // non
        }

        if (($len-$pos-1)!==4){
            return false;   // La date n'est pas sur 4 chiffres
        }

        // Le mot de passe sera l'année de naissance
        $year=substr($date,$pos+1);
        $this->pwd_ = $this->_hashPassword($year);
        return true;
    }

    // Pour les vérifications ...
    function display(){
        echo "</br>UID : $this->uid_</br>";
        echo "Prénom : $this->firstName_</br>";
        echo "Nom : $this->name_</br>";
        echo "@mail : $this->mail_</br>";
        echo "Pwd : $this->pwd_</br>";
        if (!$this->isValid()){
            echo "Les informations ne sont pas correctes</br>";
        }
    }

    // Le compte existe t'il ?
    function exists(){
        if ($this->isValid()){
            
            // Recherche de l'agent à partir de son uid
            $filter="(&(objectClass=person)(uid=$this->uid_))";
            $attributes = array("cn");
            $searchRes = $this->connection_->search($this->baseDN_, $filter, $attributes);
            $datas = $this->connection_->getEntries($searchRes);

            // Parse du résultat
            if ($datas["count"]==1){
                // Le compte existe
                return true;
            }
        }

         // Compte inconnu ou erreur ...
         return false;
    }

    // Création du compte
    function create(){
        // Vérification des paramètres
        if (!$this->isValid()){
            return false;
        }

        // Le compte sera ajouté dans le dossier prévu à cet effet
        $dn="uid=$this->uid_,$this->baseDN_";
        
        $ldapRecord['objectclass'][0] = 'top';                  // Liste des classes dont héritera le compte
        $ldapRecord['objectclass'][1] = 'person';
        $ldapRecord['objectclass'][2] = 'organizationalPerson';
        $ldapRecord['objectclass'][3] = 'inetOrgPerson';

        $ldapRecord['uid'] = $this->uid_;
        $ldapRecord['sn'] = $this->name_;
        $ldapRecord['givenName'] = $this->firstName_;
        $ldapRecord['cn'] = $this->firstName_." ".$this->name_;  
        $ldapRecord['userPassword'] = $this->pwd_; 
        
        if (strlen($this->mail_)>0){
            $ldapRecord['mail'] = $this->mail_;
        }
        
        // Tentative de création du compte
        return $this->connection_->add($dn, $ldapRecord);
    }

    // Vérification des données
    function isValid(){
        
        if (strlen($this->uid_)===0 || strlen($this->name_)===0 || strlen($this->firstName_)===0 || strlen($this->pwd_)===0){
            return false;
        }

        // oui
        return true;
    }

    // Hash du mot de passe
    function _hashPassword($password){
        $salt = substr(str_shuffle(str_repeat('ABCDEFGHIJKLMNOPQRSTUVWXYZabcdefghijklmnopqrstuvwxyz0123456789',4)),0,4);
        return '{SSHA}' . base64_encode(sha1( $password.$salt, TRUE ). $salt);
    }

    // Données membres privées
    //
    protected $firstName_;
    protected $name_;
    protected $mail_;    
    protected $uid_;            // L'uid sera le num d'abonné
    protected $pwd_;
    
    protected $connection_;     // Connection LDAP
    protected $baseDN_;
    protected $adminAccount_;   // Compte d'administration ?
}

//
//  Point d'entrée
//

// Connexion au serveur LDAP
//
$dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);       
if (!$dataServer->connect()){
    echo "Erreur - Impossible de se connecter au serveur ".LDAP_DATA_HOST."</br>";
    exit;
}

// On s'assure que les OU utilisées existent
//  sinon elles sont créées ...
//
$dataServer->createOU(LDAP_DATA_BASE_ACCOUNTS_OU, true);
$dataServer->createOU(LDAP_DATA_PFSENSE_OU, true);

// De la même manière, le compte du portail doit exister
// à défaut il sera crée avec le mot de passe par défaut
$user = new ldapUser($dataServer);
$user->createAdmin(LDAP_DATA_PFSENSE_ACCOUNT, LDAP_DATA_PFSENSE_PWD);

// Récupération du nom du fichier
if (isset($_GET[CMD_SOURCE])){
    $fileName = $_GET[CMD_SOURCE];
}else{
    //logError("Mauvaise ligne de commande</br>");
    exit;
}

// Un entête (à sauter) ?
if (isset($_GET[CMD_HEADER])){
    $whithHeader = (0 === strcmp($_GET[CMD_HEADER],"1"));
}else{
    // Pas d'entête
    $whithHeader = false;
}

// Le fichier doit exister
$file = fopen($fileName, "r");
if ($file === false){
    echo "Erreur - Impossible d'ouvrir le fichier $fileName</br>";
    exit;
}

// Le fichier est ouvert et la connexion LDAP est valide
// reste à parser le fichier ligne par ligne pour créer les utilisateurs

// Ligne d'entête
if ($whithHeader){
    fgetcsv($file, 0, VALUE_SEP);
}

$lineID=1;
$createdAccounts=0;
while (($line = fgetcsv($file, 0, VALUE_SEP)) !== FALSE) {
    $num = count($line);
    if ($num>=VALUE_MIN){

        //print_r($line);
        
        // Création de l'objet user
        $user = new ldapUser($dataServer);

        // On lui passe les paramètres
        $user->setfName($line[0]);
        $user->setName($line[1]);
        $user->setID($line[2]);
        $user->setMail($line[3]);
        $user->setBirthDate($line[4]);
        $user->display();
        
        // Le compte ne doit pas exister ...
        if (!$user->exists()){
            // Création du compte
            if ($user->create()){
                echo "<b>Compte ".$user->getUID()." crée avec succès</b></br>";
                $createdAccounts++;
            }else{
                echo "Erreur - Impossible de créer le compte ".$user->getUID()."</br>";
            }
        }else{
            // Le compte existe déja ...
            echo "Le compte ".$user->getUID()." existe déja</br>";
        }
    }else{
        echo "Erreur - Le format de la ligne #$lineID est incorrect</br>";
    }
    $lineID++;
}

// Fermeture ...
fclose($file);

if ($whithHeader){
    $lineID--;
}
echo "</br><b>$lineID lignes lues</b></br>";
echo "<b>$createdAccounts comptes crées</b>"
?>  