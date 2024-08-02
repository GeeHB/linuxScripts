<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	ldapAgentsList.php
// --
// --	Auteur : JHB
// --
// --	Date : 18/08/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Liste des agents d'une OU
// --
// --   Appel : {serveur}/ldapAgentsList.php?ou={DN de l'OU à analyser}
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');

// Récupération du DN de l'ou
//	
$ou = "";
if (isset($_POST[CMD_OU]))
{
	$ou=$_POST[CMD_OU];
}
else
{
    if (isset($_GET[CMD_OU]))
    {
        $ou=$_GET[CMD_OU];
    }
}

// Remplissage de la liste des agents
//
function _fillList($lServer, $ou)
{
    // Mon tableau est vide
    $agentList = array();
    
    // Tous les agents de l'ou (ayant un nom et un identifiant)
    $filter="(&(objectClass=inetOrgPerson)(sn=*)(uid=*))";
    $attributes = array("uid", "givenName", "sn", "smhPhoto");
    $searchRes=$lServer->search($ou, $filter, $attributes, false);
    if ($searchRes===false)
    {
        return $agentList;
    }
    $datas = $lServer->getEntries($searchRes);
    $max = $datas["count"];

    for ($index = 0; $index<$max; $index++)
    {
      $prenom = "";
      $photo = PHOTOS_DEFAULT;
            
      // un prénom ?
      if (array_key_exists("givenname", $datas[$index]))
      {
        $prenom = $datas[$index]["givenname"][0];
      }

      // une photo ?
      if (array_key_exists("smhphoto", $datas[$index]))
      {
        $photo = $datas[$index]["smhphoto"][0];
      }
        
      // Ajout au tableau
      $agentList[$datas[$index]["sn"][0]] = array($prenom, $photo, $datas[$index]["uid"][0]);
    }
    
    // Tri du tableau selon la valeur des clés
    ksort($agentList);
    
    // Terminé
    return $agentList;
}

//
//	Code
//

// On commence par se connecter à LDAP
$lServer = new ldapConnection(LDAP_DATA_HOST, LDAP_DATA_USER_DN, LDAP_DATA_USER_PWD);
$len = strlen($ou);
if ($len>0 && $lServer->connect())
{
    if (strpos($ou, '"') === 0)
    {
      $ou = substr($ou, 1, $len-2);
    }
    
    // Remplissage de la liste des agents de l'ou
    $agents = _fillList($lServer, $ou);
}
else
{
  // pas d'agents
  $agents = array();
}

?>
<link rel="stylesheet" type="text/css" href="/tests/ldapAgentsList.css" />
<script>
  function filterAgents() {
    var input, filter, table, tr, td, i;
    input = document.getElementById("agentSearch");
    filter = input.value.toUpperCase();
    table = document.getElementById("agentTable");
    tr = table.getElementsByTagName("tr");
    for (i = 0; i < tr.length; i++) {
      td = tr[i].getElementsByTagName("td")[1];
      if (td) {
        if (td.innerHTML.toUpperCase().indexOf(filter) > -1) {
          tr[i].style.display = "";
        } else {
          tr[i].style.display = "none";
        }
      }       
    }
  }
</script>
<?php
  if (count($agents) == 0)
  {
    // Pas d'agents => pas de contenu
    echo "Pas d'agents";
  }
  else
  {
    // Génération de la liste HTML
    //
?>
  <input type="text" id="agentSearch" onkeyup="filterAgents()" placeholder="Rechercher..." title="Prénom ou nom à rechercher">
  <table id="agentTable">
    <tr class="header">
      <th style="width:30px;"></th>
      <th>Prénom et Nom</th>
    </tr>
<?php
    foreach($agents as $nom => $infos)
    {                    
      // On conserve li'dentifiant de l'agent
      echo "<tr id=\"".$infos[2]."\">\n";
      
      // L'image
      echo "<td><img src=\"".PHOTOS_PATH."/".$infos[1]."\" height=\"24\" width=\"18\"</td>\n";

      // Le prénom puis le nom
      echo "<td>".$infos[0]."&nbsp;".$nom."</td>\n";
      
      echo "</tr>\n";
    }
    
?>
  </table>
<?php
  }
?>