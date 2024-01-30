<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	Fichier :   ldadConnection.php
// --
// --	Auteur :    JHB
// --
// --	Date :      24/04/2018
// --
// --	Version :   3.2.1
// --
// --   Description :   Définition de la classe ldapConnection  
// --                   Wrapper pour les accès aux serveurs LDAP
// --
// -----------------------------------------------------------------------------------------------------

//
// Constantes publiques
//

define("LDAP_OK", 0);

define("LDAP_ERR_INVALID_PARAMETERS", 1);
define ("LDAP_ERR_INVALID_PROTOCOL_VERSION", 2);

define ("LDAP_ERR_NO_CONNECTION", 10);
define("LDAP_ERR_CONNECT", 13);
define("LDAP_ERR_BIND", 14);
define("LDAP_ERR_OBJECT_NOT_FOUND", 15);
define ("LDAP_ERR_SEARCH", 16);

define("LDAP_ERR_UNKNOWN", 254);

// Quelques préfixes
//
define("LDAP_PREFIX_CN","cn=");
define("LDAP_PREFIX_DC","dc=");
define("LDAP_PREFIX_O","o=");
define("LDAP_PREFIX_OU","ou=");
define("LDAP_PREFIX_UID","uid=");


//
// classe ldapConnection
//
class ldapConnection
{
    // Construction
    //
    function __construct($host, $user = "", $pwd = ""){
       $this->init();
       $this->host_ = $host;
       $this->user_ = $user;
       $this->pwd_ = $pwd;
    }
   
    // Destruction
    //
    function __destruct (){
        // Deconnexion
        $this->disconnect();
    }

    // Initialisation des données membres
    //
    function init(){
        $this->connection_ = NULL;
        $this->status_ = LDAP_OK;
        $this->host_ = NULL;
        $this->user_ = NULL;
        $this->pwd_ = NULL;  
    }

    // Code erreur
    //
    function getLastError(){ 
        return $this->status_;
    }

    // Identifiant de connection
    //
    function getConnection(){
        return $this->connection_;
    }

    // Suis je conneté au serveur LDAP ?
    //
    function isConnected(){
        return ($this->connection_ != NULL);
    }

    // Nom complet d'un utilisateur à partir de son uid
    //
    function uid2UserDN($uid){
        $len = strlen($uid);
        if ($len == 0){
            return false;
        }

        $DN = LDAP_PREFIX_UID.$uid.",".LDAP_PREFIX_OU.LDAP_USERS_OU.",".LDAP_DATA_BASE_DN;
        return $DN;
    }
    
    // Connexion
    //
    function connect(){
        $this->status_ = LDAP_OK;

        // Au moins un nom de serveur ...
        if (!strlen($this->host_)){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }
        
        // Déja fait et toujours connecté ?
        if ($this->connection_ != NULL){
            return true;
        }
        
        // Serveur ...
        $this->connection_ = ldap_connect($this->host_);
        if (!$this->connection_){
            // Erreur lors de la connexion au serveur LDAP
            $this->status_ = LDAP_ERR_CONNECT;
            return false;
        }
        
        // LDAP V3
        if (!ldap_set_option($this->connection_, LDAP_OPT_PROTOCOL_VERSION, 3)){
            // Le serveur LDAP n'est pas compatible avec la version 3 du protocole
            $this->status_ = LDAP_ERR_INVALID_PROTOCOL_VERSION;
            return false;
        }
        
        // Authentification
        $ldapbind = ldap_bind($this->connection_, $this->user_, $this->pwd_);
        if (!$ldapbind){
            // Erreur lors du 'bind' au serveur LDAP"
            $this->error_ = LDAP_ERR_BIND;
            return false;
        }
                
        // Ok
        return true;
    }

    // L'objet existe  t'il ?
    //
    function exists($objectDN){
        $ret = strlen($objectDN);
        if ($ret === false || $ret == 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }
        
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        // Recherche de l'objet en question
        $attributes = array("objectClass");
        $res = $this->search($objectDN, "(objectClass=*)", $attributes, true);
        if ($res === false){
            return false;
        }

        $datas = $this->getEntries($res);
        if ($datas == false){
            return false;
        }

        // Au moins un élément ?
        return ($datas["count"] > 0);
    }

    // Recherche
    //  $subTree spécifie s'il faut rtechercher dans le sous-arbre ( = true)
    //  ou juste dans le dossier (=false)
    //
    function search($baseDN, $filter, $attributes, $subTree = true){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        // Vérification des paramètres
        $lenDN = strlen($baseDN);
        $lenFilter = strlen($filter);
        if ($lenDN == 0 || $lenFilter == 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }
               
        $this->status_ = LDAP_OK;

        if ($subTree){
            // Recherche de type "sous-arbre"
            return ldap_search($this->connection_, $baseDN, $filter, $attributes);
        }
        else{
            // Recherche uniquement dans le container
            return ldap_list($this->connection_, $baseDN, $filter, $attributes);
        }
     }

    // Comparaison de la valeur d'un attribut
    function compare($dn, $attribute, $value){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        $this->status_ = LDAP_OK;
        return ldap_compare($this->connection_, $dn, $attribute, $value);
    }
    
    // Accès aux données
    //
    function getEntries( $resultIdentifier){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        $this->status_ = LDAP_OK;
        return ldap_get_entries($this->connection_, $resultIdentifier);
    }

    // DN de l'entrée fournie
    function getDN($entry, $index = 0){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        //return ldap_get_dn($this->connection_, $entry);
        return $entry[$index]["dn"];
    }

    // Ajout d'une entrée
    function add($dn, $entry){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        return ldap_add($this->connection_, $dn, $entry);
    }

    // Modification des attributs d'un objet
    function modify($dn, $values){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        return ldap_modify($this->connection_, $dn, $values);
    }

    // L'utilisateur est-il membre d'un groupe ?
    //
    function isMemberOf($baseDN, $userUid, $groupName){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        // Le nom du groupe doit être renseigné
        $len = strlen($groupName);
        $lenUid = strlen($userUid);
        if ($len == 0 || $lenUid == 0 || 0 == strlen($baseDN)){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }

        // Recherche d'un groupe ayant ce nom
        $filter="(&(objectClass=posixGroup)(cn=$groupName))";
		$attributes = array("memberUid");	    // Je retire la liste des membres
		$searchRes=$this->search($baseDN, $filter, $attributes);
        if ($searchRes == false){
            $this->status_ = LDAP_ERR_SEARCH;
            return false;
        }
		
        $datas = $this->getEntries($searchRes);
        if ($datas == false){
            $this->status_ = LDAP_ERR_SEARCH;
            return false;
        }

        // Au moins un groupe ?
        if ($datas["count"]>0){
            // Le groupe a t'il des membres ?
            if (array_key_exists("memberuid", $datas[0])){
                // Suis je membre de ce groupe ?
                for ($index=0; $index<$datas[0]["memberuid"]["count"]; $index++){
                    if ($datas[0]["memberuid"][$index] == $userUid){
                        // Trouvé
                        $this->status_ = LDAP_OK;
                        return true;
                    }
                }
            }
        }

        // Non ou pas de membres du tout ...
        $this->status_ = LDAP_ERR_OBJECT_NOT_FOUND;
        return false;
    }

    // Création d'une OU (et/ou de toute la hiérarchie des prédécesseurs - $recurse = true)
    //
    function createOU($OUDN, $recurse = true, $otherClass=""){
        $ret = strlen($OUDN);
        if ($ret === false || $ret == 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }
        
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        // L'OU existe t'elle ?
        $path = ldap_explode_dn($OUDN, 0);
        $max = $path["count"];
        if ($max == 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }

        // Le "premier" élément doit être une ou
        if (strpos($path[0], LDAP_PREFIX_OU) !== 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }

        $first=0;       // Par défaut je ne vérifie que la dernière ou
        if ($recurse){
            while ($first<$max && (strpos($path[$first], LDAP_PREFIX_OU) === 0)){
                $first++;
            }

            $first--;
        }
        
        // Vérification et création des ou
        while ($first>=0){
            // Juste le nom de l'ou
            $ou = substr($path[$first],3);
            
            // son dn complet
            $currentDN = "";
            for ($index=$first; $index<$max;$index++){
                $currentDN=$currentDN.",".$path[$index];
            }
            $currentDN=substr($currentDN,1);
            //echo "$currentDN</br>";

            if (!$this->exists($currentDN)){
                $ldapRecord['objectclass'][0] = 'top';                  // Liste des classes dont héritera le compte
                $ldapRecord['objectclass'][1] = 'organizationalUnit';
                if (strlen($otherClass)>0){
                    $ldapRecord['objectclass'][2] = $otherClass;        // Ajout de la classe supplémentaire
                }
      
                $ldapRecord['ou'] = $ou;
                
                // Tentative de création du compte
                if (!$this->add($currentDN, $ldapRecord)){
                    return false;
                }
            }

            // Suivant ...
            $first--;
        }

        // Terminé
        return true;
    }

    // Suppression d'un objet
    //
    function delete($dn){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }

        if ($dn == null || strlen($dn) == 0){
            $this->status_ = LDAP_ERR_INVALID_PARAMETERS;
            return false;
        }
        return ldap_delete($this->connection_, $dn);
    }

    // Changement d'encodage du mot de passe
    //
    public static function decodePassword(&$password)
	{
		// Y a t'il des caractères non ASCII ?
		if (preg_match('/[^\x20-\x7F]/', $password) || strpos($password, '\\x') !== false)
		{
			// replace \x encoded non-ascii chars in password, as they are used eg. by Thunderbird for German umlauts
			if (strpos($password, '\\x') !== false)
			{
				$password = preg_replace_callback('/\\\\x([0-9A-F]{2})/i', function($matches){
					return chr(hexdec($matches[1]));
				}, $password);
			}
            
            // Conversion en iso 8859-1
            //
            //  le commentaire source dit exactement l'inverse ...

            // try translating the password from iso-8859-1 to utf-8
            //$password = Api\Translation::convert($password, 'iso-8859-1');
            $password = mb_convert_encoding($password, "ISO-8859-1");
            
            // Modification(s) effectuée(s)
            return true;
        }
        
        // Rien à faire
		return false;
	}
    
    // Deconnexion
    //
    function disconnect(){
        if ($this->connection_ > 0){
            ldap_unbind($this->connection_);            
        }
        
        $this->init();
    }

    // Une erreur ?
    //
    function error(){
        if ($this->connection_ == NULL){
            $this->status_ = LDAP_ERR_NO_CONNECTION;
            return false;
        }
        
        return ldap_error($this->connection_);
    }
    
    // Données membres privées
    //
    protected $connection_;
    protected $status_;
    
    protected $host_;
    protected $user_;
    protected $pwd_;
}

?>
