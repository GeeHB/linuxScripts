<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	directions.php
// --
// --	Auteur : JHB
// --
// --	Date : 10/04/2017
// --
//--
// -----------------------------------------------------------------------------------------------------

    set_include_path("/var/www/html/organigramme");
    require('sharedConsts.php');
    require('ldapConnection.php');	

    $dirList = array();
    
    // Récupération des DN de tous les managers "actifs"
    $dataServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);    
            
    if ($dataServer->connect()){           
        // Recherche des ou ayants "Direction" dans leur description
        $baseFilter="(&(objectClass=organizationalUnit)(description=Direction*)(!(ou=Administration)))";
        //$baseFilter="(&(objectClass=organizationalUnit)(description=Direction*))";
        $attributes = array("description");
        $searchRes = $dataServer->search(LDAP_DATA_BASE_DN, $baseFilter, $attributes);
        $datas = $dataServer->getEntries($searchRes);
        for($index=0; $index<$datas["count"]; $index++)
        {
            // Extraction de l'uid
            $dn = ldap_get_dn($datas[$index]);
            $dirList[$datas[$index]["description"][0]] = $dn;   
        }

        // Tri ...
        ksort($dirList);

        
        // Affichage du résultat
        //
?>
        <form action="/action_page.php">
        <input list="managers" name="manager">
        <datalist id="managers">
<?php
        foreach($dirList as $name=>$values)
        {
            echo "<option value=\"".$name."\">\n";
        }
?>
        </datalist>            
      </form>
<?php

    }
  