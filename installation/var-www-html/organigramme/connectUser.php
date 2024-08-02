<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   connectUser.php
// --
// --	Auteur :    JHB
// --
// --	Date :      11/05/2018
// --
// --	Version :   3.3.2
// --
// --   Description : Vérification des informations de connexion LDAP
//--					Si les informations sont valides, les différents attributs
//--					recherchés sont positionnés dans des cookies
//--
//--	Appel	:	POST - login={login}&pwd={mot de passe}
//--
//--	Retour	:	L'appel retourne un tableau de résultat au format JSON.
//--					La clé "codeRetour" contient le code retour principal. D'autres clés sont ajoutées avec les valeurs des attributs 
//--					lorsque la connexion a pu être établie
//--	
//--					OK : 	codeRetour => "Ok"
//--							[{attribut LDAP} => {Première valeur de l'attribut}] n fois
//--
//--					KO : 	codeRetour => Code de l'erreur
//--                            messageErreur => Message associé
//--
// -----------------------------------------------------------------------------------------------------

require_once('sharedConsts.php');
require_once('logManager.php');	
require_once('ldapConnection.php');	

// Informations sur un utilisateur
//
class uInfos {
    
    function __construct($dn) {
        $this->dn_ = $dn;
        $this->service_ = "";
        $this->direction_ = "";
    }

    // Données membres
    public $dn_;
    public $service_;
    public $direction_;
}

// Un serveur d'authentification
//
class authServer{
    // Construction
    function __construct($logs, $host, $baseDN, $user, $pwd) {
        // Initialisation des données membres
        $this->server_ = null;
        $this->host_ = $host;
        $this->user_ = $user;
        $this->password_ = $pwd;
        $this->logs_ = $logs;

        // Il peut y avoir plusieurs baseDN
        $this->baseDN_ = array();
        array_push($this->baseDN_, $baseDN);

        $this->baseRootDN_ = "";
    }

    // Ajout d'un baseDN
    function addBaseDN($baseDN){
        if ($baseDN == null || strlen($baseDN) == 0){
            return;
        }
        array_push($this->baseDN_, $baseDN);   // vérifier que le base DN n'est pas déja ajouté
    }

    // Connexion
    function connect($user = null, $password = null){
        
        $login = "";
        $pwd = "";
        
        // Valeurs par défaut si pas de paramètres
        if ($user == null){
            $login = $this->user_;
            $pwd = $this->password_;
        }else{
            $login = $user;
            $pwd = $password;
        }

        // Vérifications ...
        if (0 == strlen($login) || 0 == strlen($pwd)){
            return false;
        }

        // On se deconnecte ...
        if ($this->server_ != null){
            $this->server_->disconnect();
        }

        // ... puis on se connecte (à nouveau)
        $this->server_ = new ldapConnection($this->host_, $login, $pwd);
        if (!$this->server_->connect()){
            $this->server_ = null;
            return false;
        }

        // Ok
        return true;
    }

    // Serveur LDAP
    //
    function getServer(){
        return $this->server_;
    }

    // L'utilisateur est-il valide ?
    function checkUser($login, $password){
        // Quelques vérifications
        if ($this->server_ == null || 
            0 == strlen($login) || 0 == strlen($password)){
            return false;
        }

        // L'utilisateur doit exister ...
        $dn = $this->_findUserByLogin($login);
        if (false === $dn){
            
            // S'il y a plusieurs baseDN
            if (sizeof($this->baseDN_)>1){
                // On cherche le compte dans le second dossier
                if ($this->_findUserByLogin($login, $this->baseDN_[1])){
                    // Le compte existe mais n'est pas ventilé dans l'organigramme
                    $this->logs_->add("Le compte $login n'est pas dans la base de l'organigramme mais est présent dans ".$this->baseDN_[1]);
                }
            }
            
            return false;
        }
        
        // Vérification du mot de passe en se connectant au nom de l'agent
        if ($this->connect($dn, $password)){
            $this->logs_->add("Connexion de $login sur ".$this->host_);
            return $dn;     // Je retourne son DN
        }
        
        // Le mot de passe n'est pas correct
        $this->logs_->add("Erreur de mot de passe pour $login sur ".$this->host_." DN : $dn");
        return false;
    }

    // version 2 compatible avec les accents et autres caactères encodés !!!
    function checkUserEx($login, $password){
        // Quelques vérifications
        if ($this->server_ == null || 
            0 == strlen($login) || 0 == strlen($password)){
            return false;
        }

        // L'utilisateur doit exister ...
        $dn = $this->_findUserByLogin($login);
        if (false === $dn){
            
            // S'il y a plusieurs baseDN
            if (sizeof($this->baseDN_)>1){
                // On cherche le compte dans le second dossier
                if ($this->_findUserByLogin($login, $this->baseDN_[1])){
                    // Le compte existe mais n'est pas ventilé dans l'organigramme
                    $this->logs_->add("Le compte $login n'est pas dans la base de l'organigramme mais est présent dans ".$this->baseDN_[1]);
                }
            }
            
            return false;
        }
        
        // Vérification du mot de passe en le comparrant à la version enregistrée dans l'annuaire
        $ret = $this->server_->compare($dn, "userPassword", $password);
        //$ret = $this->server_->compare($dn, "uid", "j.henrybarnaudiere");
        if ($ret === true){
            $this->logs_->add("Connexion de $login sur ".$this->host_);
            return $dn;     // Je retourne son DN
        } else if ($ret === -1 ){
            $this->logs_->add("Erreur LDAP : ".$this->server_->error());
        } else {    
            // Le mot de passe n'est pas correct
            $this->logs_->add("Erreur de mot de passe pour $login sur ".$this->host_." DN : $dn");
        }

        return false;
    }

    // Recherche du service et de la direction d'un agent à partir de son DN
    //
    function getService($user){
        // Vérifications
        if (null == $this->server_ || !$this->server_->isConnected() || 
            0 == strlen($user->dn_)){
            return;
        }

        // Appel de la fonction récursive
        return $this->_getService($user, $user->dn_);
    }

    function _getService($user, $currentDN){

        if (0 == strlen($currentDN)){
            return;
        }

        $deb = strpos($currentDN, LDAP_PREFIX_OU, 1);
        if (!$deb){
            // Rien trouvé ...
            return;
        }

        // On "coupe" la chaine
        $currentDN = substr($currentDN, $deb);
        $ous = ldap_explode_dn($currentDN, 0);

        // On récupère la description ...
        $filter="(&(objectClass=organizationalUnit)($ous[0])(description=*))";
        $attributes = array("description");

        $searchRes=$this->server_->search($currentDN, $filter, $attributes);
        $res = $this->server_->getEntries($searchRes);

        $service = '';

        if ($res["count"]){
            $service = $res[0]["description"][0];
        }

        // L'attribut était renseigné 
        if (strlen($service)){
            // C'est un service
            if (1 == strpos($service,"ervice")){
                $user->service_ = $service;							
            }		
            else		
            {
                // C'est une direction
                if (1 == strpos($service,"irection")){
                    $user->direction_ = $service;				

                    // Par défaut c'est aussi le nom du service
                    if (!strlen($user->service_)){ 
                        $user->service_ = $service; 
                    }

                    // On s'arrête là
                    return;
                }
            }
        }

        // Sinon on continue
        $this->_getService($user, $currentDN);
    }

    // Recherche d'un utilisateur par son login sur le serveur
    //
    //      retourne le DN (si existant) ou false en cas d'erreur
    //
    function _findUserByLogin($login, $baseDN = null){
        
        // Connecté ?
        //
        if (null == $this->server_ || false == $this->server_->isConnected()){
            return false;
        }

        // Quelle base de recherche
        if (null == $baseDN){
            // A défaut on utilise celle "principale" de l'objet
            $bDN = $this->baseDN_[0];
        }else{
            $bDN = $baseDN;
        }
        
        // Recherche
        //
        $filter="(&(objectClass=person)(uid=$login))";
        $attributes = array("cn");
        $searchRes = $this->server_->search($bDN, $filter, $attributes);
        if (false === $searchRes){
            // Impossible de se connecter au serveur
            return false;
        }
        
        $datas = $this->server_->getEntries($searchRes);
        $count = $datas["count"];
        if ($count>0){
            // Si plusieurs on log l'anomalie
            if ($count > 1){
                $this->logs_->add("$count comptes avec le login : $login");
            }   

            // Puis on prend le DN du premier retourné ...
            return $datas[0]["dn"];
        }

        // Non trouvé
        $this->logs_->error("Le compte $login n'est pas connu sur ".$this->host_);
        return false;
    }

    // L'utilisateur est-il membre d'un groupe (à partir de cette connexion)
    function isMemberOf($login, $groupShortName){
        if ($this->server_ == null || !$this->server_->isConnected()){
            return false;
        }

        // Ai-je déja la racine ?
        if (strlen($this->baseRootDN_) == 0){
            $pos = strpos($this->baseDN_[0], LDAP_PREFIX_DC);
            if (0 === $pos){
                $pos = strpos($this->baseDN_[0], LDAP_PREFIX_O);

                // DC mal structuré
                if (0 ===$pos){
                    return false;
                }
            }

            // On conserve uniquement la "racine"
            $this->baseRootDN_ = substr($this->baseDN_[0], $pos);
            // echo $this->baseRootDN_."</br>";
        }
        
        // Recherche ...
        return $this->server_->isMemberOf($this->baseRootDN_, $login, $groupShortName);
    }

    // Génération du DN d'un groupe à partir de son nom
    //
    function _group2DN($groupName){
        return LDAP_PREFIX_CN.$groupName.",".LDAP_DATA_BASE_GROUPS_DN;
    }

    // Données membres privées
    private $server_;       // Connexion LDAP
    
    private $host_;         // Information(s) sur le serveur

    private $user_;         // Compte d'admin
    private $password_;
    
    private $baseDN_;       // liste des DN (le premier est celui par défaut)
    private $baseRootDN_;   // Racine pour toues les recherches
    
    private $logs_;
}

//
// Point d'entrée
//

header("Content-Type: text/html; charset=UTF-8");

// Code(s) retours
//
$retList = array();

// Récupération des paramètres
//

// Nettoyage de la chaine
$_POST = array_map('stripslashes', $_POST);

$login = "";
$pwd = "";
if (isset($_POST[CMD_LOGIN]))
{
    $login = $_POST[CMD_LOGIN];
    
    // Génération du DN
    $userDN = LDAP_PREFIX_UID.$login.",".LDAP_AUTH_BASE_DN;
}
else
{
    // juste pour les tests ...
    if (isset($_GET[CMD_LOGIN]))
    {
        $login = $_GET[CMD_LOGIN];
        
        // Génération du DN
        $userDN = LDAP_PREFIX_UID.$login.",".LDAP_AUTH_BASE_DN;
    }   
}

if (isset($_POST[CMD_PWD]))
{
    $pwd = $_POST[CMD_PWD];
}
else
{
    if (isset($_GET[CMD_PWD]))
    {
        $pwd = $_GET[CMD_PWD];
    }   
}

// Nettoyage du mot de passe et remplacement de caractères "HTML"
$in = ['<', '>'];
$out = ['&lt;', '$gt;'];
$pwd = str_replace($out, $in, $pwd);

// Mes logs ...
$from = "Authentification";
if (isset($_SERVER['REMOTE_ADDR'])){
    $from = $from." - src:".$_SERVER['REMOTE_ADDR'];
}
$logs = new logManager($from, LOG_FOLDER, LOG_INF, null, null, false);

// Connexion au serveur LDAP d'authentification
if (strlen($login) == 0 || strlen($pwd) == 0)
{
    // Mauvais paramètres (ne devrait jamais être utilisé)
    $retList[RET_JSON_CODE_KEY] = RET_KO_INVALID_PARAMETERS;
    $retList[RET_JSON_ERROR_MESSAGE_KEY] = RET_KO_INVALID_PARAMETERS_MSG;
    echo json_encode($retList);

    $logs->error(RET_KO_INVALID_PARAMETERS_MSG);
    exit;
}

// Tentative d'authentification par le serveur de données
//
//$ldapServer = new authServer($logs, LDAP_DATA_HOST, LDAP_DATA_BASE_ORG_DN, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
$ldapServer = new authServer($logs, LDAP_DATA_HOST, LDAP_DATA_BASE_ORG_DN, LDAP_DATA_ADMIN_DN, LDAP_DATA_ADMIN_PWD);
if (null == $ldapServer){
    // Impossible de crér l'objet
    $retList[RET_JSON_CODE_KEY] = RET_KO_ALLOCATION;
    $retList[RET_JSON_ERROR_MESSAGE_KEY] = RET_KO_ALLOCATION_MSG;
    echo json_encode($retList);

    $logs->error(RET_KO_ALLOCATION_MSG);
    exit;
}

// Ajout d'un second "baseDN" (ou das lquelle sont synchronisés les comptes avant ventilation)
$ldapServer->addBaseDN(LDAP_DATA_BASE_DN);

// Connexion au serveur
if ($ldapServer->connect()){
    // On vérifie les identifiants
    $dn = $ldapServer->checkUser($login, $pwd);
    if ($dn !==false){
        
        // Recherche des données pour l'utilisateur
        $filter="(&(objectClass=person)(uid=$login))";
        $attributes = array("cn", "manager", "smhposte", "description", "mail", "title", "sn", "givenname", "smhphoto", "homedirectory", "telephonenumber", "facsimiletelephonenumber");
        $searchRes = $ldapServer->getServer()->search(LDAP_DATA_BASE_DN, $filter, $attributes);
        $datas = $ldapServer->getServer()->getEntries($searchRes);

        // Parse du résultat
        if ($datas["count"]>0){
            
            // La connexion est bonne !!!
            $retList[RET_JSON_CODE_KEY] = RET_AUTH_OK;
            
            // Transformation du résultât "LDAP" en tableau JSON
            foreach($attributes as $att){
                $var = "";
                if (array_key_exists($att, $datas[0])){
                    $var = $datas[0][$att][0];
                }
                $retList[$att] = $var;                                        
            }
        
            $retList["dn"] = $dn;
            
            $connectedUser = new uInfos($dn);

            // Récupération du service et de la direction
            // Recherche du service et de la direction
            //
            $ldapServer->getService($connectedUser);
            
            $retList["direction"] = $connectedUser->direction_;
            
            // Si service = direction alors l'agent travaille dans le "service" Administration
            if ($connectedUser->direction_ == $connectedUser->service_)
            {
                $retList["service"] = SERVICE_ADMINISTRATION;
            }
            else
            {
                $retList["service"] = $connectedUser->service_;
            }
            
            // Recherche du responsable
            $dn=$retList["manager"];
            $filter="(objectClass=person)";
            $attributes = array("cn", "mail");
            $searchRes = $ldapServer->getServer()->search($dn, $filter, $attributes);
            $datas = $ldapServer->getServer()->getEntries($searchRes);
            $retList["responsable"]["cn"] = "null";
            $retList["responsable"]["mail"] = "null";
            if ($datas["count"]>0){
                // on récupère le nom complet et l'adresse mail du responsable s'ils existent
                foreach ($attributes as $att){
                    if (array_key_exists($att, $datas[0])){
                        $retList["responsable"][$att] = $datas[0][$att][0];
                    }
                    else{
                        $retList["responsable"][$att] = "";
                    }
                }
            }      

            // Détermination des ACL
            //
            $rights = SMH_NO_ACCESS;
            $displayMode = 0;   // Aucune vue particulière
            
            // Au minimum l'accès aux formulaires ...
            $rights = add2ACl($rights, SMH_ACCESS_DATA_FORMS, SMH_ACCESS_USER_FORMS);

            // Les administrateurs ont tous les droits
            if ($ldapServer->isMemberOf($login,LDAP_GROUP_ADMIN)){
                //echo "Admin</br>";
                $rights = SMH_ACCESS_ALL;

                // On affiche les num. cachés
                $displayMode = add2Acl($displayMode, SMH_MODE_SHOW_HIDDEN_PHONES);
                
                // Pas besoin de chercher d'autres droits ...
            }
            else{
                // Membre du groupe DRH ?
                if ($ldapServer->isMemberOf($login,LDAP_GROUP_RH)){
                    //echo "RH</br>";
                    $rights = add2Acl($rights, SMH_MODIFIY_VISIBILITY, SMH_VIEW_AGENT_DATAS, SMH_VIEW_STRUCT);
                }
                
                //  La Direction générale et/ou le Cabinet du Maire
                if ($ldapServer->isMemberOf($login,LDAP_GROUP_DG_CAB)){
                    //echo "DG / Cab</br>";
                    $rights = add2Acl($rights, SMH_MODIFIY_VISIBILITY, SMH_VIEW_MOBILES, SMH_VIEW_STRUCT, SMH_VIEW_HIDDEN_PHONES);

                    // On affiche les num. cachés
                    $displayMode = add2Acl($displayMode, SMH_MODE_SHOW_HIDDEN_PHONES);
                }

                // Accès aux mobiles
                if ($ldapServer->isMemberOf($login,LDAP_GROUP_MOBILES)){
                    $rights = add2Acl($rights, SMH_VIEW_MOBILES);
                }
            }

            $retList["userACL"] = $rights;
            $retList["displayMode"] = $displayMode;

        }else{
            // Pas de données pour l'utilisateur ...
            $retList[RET_JSON_CODE_KEY] = RET_KO_NO_DATA_FOR_USER;
            $retList[RET_JSON_ERROR_MESSAGE_KEY] = RET_KO_NO_DATA_FOR_USER_MSG;
            
            $logs->error("Pas de données pour $login");
        }
    }else{
        // Invalid credentials
        $retList[RET_JSON_CODE_KEY] = RET_KO_INVALID_CREDENTIALS;
        $retList[RET_JSON_ERROR_MESSAGE_KEY] = RET_KO_INVALID_CREDENTIALS_MSG;

        $logs->error("Identifiant ou mot de passe invalide pour $login");
    }
}else{
    // Impossible de se connecter au serveur ...
    $retList[RET_JSON_CODE_KEY] = RET_KO_SERVER_ERROR;
    $retList[RET_JSON_ERROR_MESSAGE_KEY] = RET_KO_SERVER_ERROR_MSG;

    $logs->error("Impossible de se connecter au serveur");
}

// Envoi des résultats au format JSON
echo json_encode($retList);
?>
