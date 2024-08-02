<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	connectUser.php
// --
// --	Auteur : JHB
// --
// --	Date : 10/04/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Vérification des informations de connexion LDAP
//--					Si les informations sont valides, les différents attributs
//--					recherchés sont positionnés dans des cookies
//--
//--	Appel	:	POST - login={login}&pwd={mot de passe}
//--
//--	Retour	:	L'appel retourne un tableau de résultat au format JSON.
//--					La clé "Retour" contient le code retour principal. D'autres clés sont ajoutées avec les valeurs des attributs 
//--					lorsque la connexion a pu être établie
//--	
//--					OK : 	"Retour" => "Ok"
//--							[{attribut LDAP} => {Première valeur de l'attribut}] n fois
//--
//--					KO : 	"Retour" => {Message d'erreur}
//--
// -----------------------------------------------------------------------------------------------------

    require('sharedConsts.php');
    require('ldapConnection.php');	

    // Code(s) retours
    //
    $retList = array();

    // Récupération des paramètres
    //
    $login = "";
    $pwd = "";
    if (isset($_POST[CMD_LOGIN]))
    {
        $login = $_POST[CMD_LOGIN];
        
        // Génération du DN
        $userDN = "uid=".$login.",".LDAP_AUTH_BASE_DN;
    }
    else
    {
        // juste pour les tests ...
        if (isset($_GET[CMD_LOGIN]))
        {
            $login = $_GET[CMD_LOGIN];
            
            // Génération du DN
            $userDN = "uid=".$login.",".LDAP_AUTH_BASE_DN;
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

    // Connexion au serveur LDAP d'authentification
    if (strlen($login) == 0 || strlen($pwd) == 0)
    {
        // Mauvais paramètres (ne devrait jamais être utilisé)
        $retList[RET_JSON_CODE_KEY] = RET_KO_INVALID_PARAMETERS;
    }
    else
    {
        $lServer = new ldapConnection(LDAP_AUTH_HOST, $userDN, $pwd);
        
        if ($lServer->connect()){
            $retList[RET_JSON_CODE_KEY] = RET_AUTH_OK;
            
            // Le mot de passe est correct, il  faut maintenant se connecter au 
            // second serveur LDAP, celui qui gère les données des comptes
            $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
            
            if ($dataServer->connect()){           
                // Recherche de l'agent à partir de son login
                $filter="(&(objectClass=person)(uid=$login))";
                $attributes = array("cn", "manager", "smhposte", "description", "mail", "title", "sn", "givenname", "smhphoto", "homedirectory", "telephonenumber", "facsimiletelephonenumber");
                $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $filter, $attributes);
                $datas = $dataServer->getEntries($searchRes);

                // Parse du résultat
                if ($datas["count"]>0){
                    // toutes les données utiles sont renvoyées dans le tableau $retList
                    foreach($attributes as $att){
                        $var = "";
                        if (array_key_exists($att, $datas[0])){
                            $var = $datas[0][$att][0];
                        }
                        $retList[$att] = $var;                                        
                    }
                
                    // Recherche du service et de la direction
                    //
                    $connectedUser = new uInfos($datas[0]["dn"]);
                    _getService($dataServer, $connectedUser, $connectedUser->_dn);
                    $retList["direction"] = $connectedUser->_direction;
                    $retList["service"] = $connectedUser->_service;
                    
                    // Recherche du responsable
                    $dn=$retList["manager"];
                    $filter="(objectClass=person)";
                    $attributes = array("cn", "mail");
                    $searchRes = $dataServer->search($dn, $filter, $attributes);
                    $datas = $dataServer->getEntries($searchRes);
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
                    
                    // Membre du groupe DRH ?
                    if ($dataServer->isMemberOf($login,LDAP_RH_ADMIN_GROUP))
                    {
                        $retList["smhDRHMember"] = 1;
                    }
                    else
                    {
                        $retList["smhDRHMember"] = 0;
                    }
                }
                else{
                    // Pas de données pour l'urtilisateur ...
                    $retList[RET_JSON_CODE_KEY] = RET_KO_UNKNOWN_USER;        
                }
            }
            else{
                $retList[RET_JSON_CODE_KEY] = RET_KO_UNKNOWN_ERROR;
            }
        }
        else{
            $retList[RET_JSON_CODE_KEY] = RET_KO_INVALID_CREDENTIALS;
        }
    }
    // Envoi des résultats au format JSON
    echo json_encode($retList);

// Recherche du service et de la direction
//
function _getService($ldapConnection, $user, $currentDN)
{
	if (strlen($currentDN) == 0)
	{
		return;
	}

	$deb = strpos($currentDN, "ou=", 1);
	if (!$deb)
	{
		// Rien trouvé ...
		return;
	}

	// On "coupe" la chaine
	$currentDN = substr($currentDN, $deb);
	$ous = ldap_explode_dn($currentDN, 0);

	// On récupère la description ...
	$filter="(&(objectClass=organizationalUnit)($ous[0])(description=*))";
	$attributes = array("description");

	$searchRes=$ldapConnection->search($currentDN, $filter, $attributes);
	$res = $ldapConnection->getEntries($searchRes);

	$service = '';

	if ($res["count"])
	{
		$service = $res[0]["description"][0];
	}

	// L'attribut était renseigné 
	if (strlen($service))
	{
		// C'est un service
		if (1 == strpos($service,"ervice"))
		{
			$user->_service = $service;							
		}		
		else		
		{
			// C'est une direction
			if (1 == strpos($service,"irection"))
			{
				$user->_direction = $service;				
	
				// Par défaut c'est aussi le nom du service
				if (!strlen($user->_service))
				{ 
					$user->_service = $service; 
				}

				// On s'arrête là
				return;
			}
		}
	}

	// Sinon on continue
	_getService($ldapConnection, $user, $currentDN);
}

// Informations sur un utilisateur
//
class uInfos {
	    
        function __construct($dn) {
            $this->_dn = $dn;
            $this->_service = "";
            $this->_direction = "";
        }

        // Données membres
        public $_service;
        public $_direction;
        public $_dn;
	}
?>
