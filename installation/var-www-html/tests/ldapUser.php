<?php
// -----------------------------------------------------------------------------------------------------
// --
// --	ldapUser.php
// --
// --	Auteur : JHB
// --
// --	Date : 17/07/2017
// --
// --	Version : 1.0.1
// --
// --   Description : Utilisateur / Agent dans LDAP
// --
// --                   Définition de la classe ldapUser
// --
// -----------------------------------------------------------------------------------------------------

set_include_path("/var/www/html");

require('sharedConsts.php');
require('ldapConnection.php');

// Définition de la classe
//
class ldapUser
{
    //
    // Méthodes publiques
    //

    // Construction
    //
    function __construct($fName, $name, $matricule="", $uid = "")
    {
        // Initialisations
        $this->_initChars();
        $this->matricule_ = $matricule;
        
        // Conservation des noms et prénoms modifiés
        $this->firstName_ = $this->_2lower($fName);
        $this->name_ = $this->_2lower($name);

        // Nom complet
        $this->displayName_ = $this->firstName_." ".$this->name_;

        // Identifiant
        if (strlen($uid) === 0)
        {
            $this->newUid();
        }
        else
        {
            $this->uid_ = $uid;
        }
    }

    // Accès
    //
    public function displayName(){
        return $this->displayName_;
    }

    public function uid(){
        return $this->uid_;
    }

    public function matricule(){
        return $this->matricule_;
    }

    // Toutes les valeurs d'un attribut
    public function attribute($name)
    {
        if ($name === null || strlen($name) == 0)
        {
            // Attribut inconnu
            return false;
        }

        if (array_key_exists($name, $this->attributes_))
        {
            // L'attribut existe
            return $this->attributes_[$name];
        }

        // Non trouvé
        return false;
    }

    // Tous les attributs
    public function attributes(){
        return $this->attributes_;
    }

    // Ajout d'une couple {attribut} = {valeur}
    //
    public function addValue($attr, $value, $monoValuated = true)
    {
        if ($attr === null || strlen($attr) == 0)
        {
            // L'attribut doit etre renseigné
            return false;
        }

        // Si la valeur est nulle, on supprime l'attribut
        if ($value === null)
        {
            $len = 0;
        }
        else
        {
            $len = strlen($value);
        }

        if (array_key_exists($attr, $this->attributes_))
        {
            if ($len > 0)
            {
                if ($monoValuated == true)
                {
                    $this->attributes_[$attr][0] = $value;
                }
                else
                {
                   // Ajout de la valeur
                   $count = $this->attributes_[$attr]["count"];
                   $this->attributes_[$attr][$count] = $value;

                   // Mise à jour du nombre de valeurs
                   $this->attributes_[$attr]["count"] = $count + 1;
                }
            }
            else
            {
                // Supression de la ou des valeurs
                unset($this->attributes_[$attr]);
            }
        }
        else
        {
            // Ajout
            if ($len > 0)
            {
                $this->attributes_[$attr] = array("count"=>1, 0 => $value);
            }
        }
    }

    // Suppression d'un attribut
    //
    public function deleteAttribute($attr, $monoValuated = true)
    {
        return $this->addValue($attr, null, $monoValuated);
    }

    // Création d'un uid à partir des noms et prenoms
    //
    protected function newUid($count = 1)
    {
        // La ou les premières lettres du prénom
        if ($count <= 0)
        {
            $count = 1;
        }

        if ($count <= strlen($this->firstName_))
        {
            $lower = $this->_removeAccents($this->firstName_);
            $this->uid_ = substr($lower, 0, $count);
        }

        // puis le nom
        $this->uid_ = $this->uid_.$this->name_;
        
        // Retrait des espaces et "-"
        $this->uid_ = str_replace(' ', '', $this->uid_);
        $this->uid_ = str_replace('-', '', $this->uid_);

        // en minuscules
        $this->uid_ = strtolower($this->uid_);

        // Retrait des accents
        $this->uid_ = $this->_removeAccents($this->uid_);
    }

    // Méthodes privées
    //
    
    // Mise en "minuscules" d'une chaine de caractères
    protected function _2lower($src)
    {
        $len = strlen($src);
        if ($len == 0)
        {
            return ""; // La source est vide
        }
        
        $source = trim($src);   // Retrait des espaces en début et fin de mot
        $len = strlen($source);
        if ($len == 0)
        {
            return ""; // La source est vide
        }
        
        // On met toute la chaine en minuscules
        $out = strtolower($source);
               
        // On remet certains caractères en majuscules ...
        $upper = true;
        $len--;
        for ($index=0; $index<$len; $index++)
        {
            if ($upper === true)
            {
                $out = substr_replace($out, strtoupper($source{$index}),$index, 1);
                $upper = false;
            }

            // Cas des noms et prénoms composés
            $char = $source{$index};
            
            if ($char == '-' ||  $char == ' ')
            {
                $upper = true;
            }            
        }
        
        return $out;
    }

    // Retrait des accents
    //
    protected function _removeAccents($source)
    {
        // Est ce nécessaire ?
        if ( !preg_match('/[\x80-\xff]/', $source))
        {
            return $source;  // non
        }

        $string = strtr($source, $this->chars_);
        return $string;
    }

    // Table de caractères
    private function _initChars()
    {
        // Table de correspondance pour les accents
        $this->chars_ = array(
            // Decompositions for Latin-1 Supplement
            chr(195).chr(128) => 'A', chr(195).chr(129) => 'A',
            chr(195).chr(130) => 'A', chr(195).chr(131) => 'A',
            chr(195).chr(132) => 'A', chr(195).chr(133) => 'A',
            chr(195).chr(135) => 'C', chr(195).chr(136) => 'E',
            chr(195).chr(137) => 'E', chr(195).chr(138) => 'E',
            chr(195).chr(139) => 'E', chr(195).chr(140) => 'I',
            chr(195).chr(141) => 'I', chr(195).chr(142) => 'I',
            chr(195).chr(143) => 'I', chr(195).chr(145) => 'N',
            chr(195).chr(146) => 'O', chr(195).chr(147) => 'O',
            chr(195).chr(148) => 'O', chr(195).chr(149) => 'O',
            chr(195).chr(150) => 'O', chr(195).chr(153) => 'U',
            chr(195).chr(154) => 'U', chr(195).chr(155) => 'U',
            chr(195).chr(156) => 'U', chr(195).chr(157) => 'Y',
            chr(195).chr(159) => 's', chr(195).chr(160) => 'a',
            chr(195).chr(161) => 'a', chr(195).chr(162) => 'a',
            chr(195).chr(163) => 'a', chr(195).chr(164) => 'a',
            chr(195).chr(165) => 'a', chr(195).chr(167) => 'c',
            chr(195).chr(168) => 'e', chr(195).chr(169) => 'e',
            chr(195).chr(170) => 'e', chr(195).chr(171) => 'e',
            chr(195).chr(172) => 'i', chr(195).chr(173) => 'i',
            chr(195).chr(174) => 'i', chr(195).chr(175) => 'i',
            chr(195).chr(177) => 'n', chr(195).chr(178) => 'o',
            chr(195).chr(179) => 'o', chr(195).chr(180) => 'o',
            chr(195).chr(181) => 'o', chr(195).chr(182) => 'o',
            chr(195).chr(182) => 'o', chr(195).chr(185) => 'u',
            chr(195).chr(186) => 'u', chr(195).chr(187) => 'u',
            chr(195).chr(188) => 'u', chr(195).chr(189) => 'y',
            chr(195).chr(191) => 'y',
            // Decompositions for Latin Extended-A
            chr(196).chr(128) => 'A', chr(196).chr(129) => 'a',
            chr(196).chr(130) => 'A', chr(196).chr(131) => 'a',
            chr(196).chr(132) => 'A', chr(196).chr(133) => 'a',
            chr(196).chr(134) => 'C', chr(196).chr(135) => 'c',
            chr(196).chr(136) => 'C', chr(196).chr(137) => 'c',
            chr(196).chr(138) => 'C', chr(196).chr(139) => 'c',
            chr(196).chr(140) => 'C', chr(196).chr(141) => 'c',
            chr(196).chr(142) => 'D', chr(196).chr(143) => 'd',
            chr(196).chr(144) => 'D', chr(196).chr(145) => 'd',
            chr(196).chr(146) => 'E', chr(196).chr(147) => 'e',
            chr(196).chr(148) => 'E', chr(196).chr(149) => 'e',
            chr(196).chr(150) => 'E', chr(196).chr(151) => 'e',
            chr(196).chr(152) => 'E', chr(196).chr(153) => 'e',
            chr(196).chr(154) => 'E', chr(196).chr(155) => 'e',
            chr(196).chr(156) => 'G', chr(196).chr(157) => 'g',
            chr(196).chr(158) => 'G', chr(196).chr(159) => 'g',
            chr(196).chr(160) => 'G', chr(196).chr(161) => 'g',
            chr(196).chr(162) => 'G', chr(196).chr(163) => 'g',
            chr(196).chr(164) => 'H', chr(196).chr(165) => 'h',
            chr(196).chr(166) => 'H', chr(196).chr(167) => 'h',
            chr(196).chr(168) => 'I', chr(196).chr(169) => 'i',
            chr(196).chr(170) => 'I', chr(196).chr(171) => 'i',
            chr(196).chr(172) => 'I', chr(196).chr(173) => 'i',
            chr(196).chr(174) => 'I', chr(196).chr(175) => 'i',
            chr(196).chr(176) => 'I', chr(196).chr(177) => 'i',
            chr(196).chr(178) => 'IJ',chr(196).chr(179) => 'ij',
            chr(196).chr(180) => 'J', chr(196).chr(181) => 'j',
            chr(196).chr(182) => 'K', chr(196).chr(183) => 'k',
            chr(196).chr(184) => 'k', chr(196).chr(185) => 'L',
            chr(196).chr(186) => 'l', chr(196).chr(187) => 'L',
            chr(196).chr(188) => 'l', chr(196).chr(189) => 'L',
            chr(196).chr(190) => 'l', chr(196).chr(191) => 'L',
            chr(197).chr(128) => 'l', chr(197).chr(129) => 'L',
            chr(197).chr(130) => 'l', chr(197).chr(131) => 'N',
            chr(197).chr(132) => 'n', chr(197).chr(133) => 'N',
            chr(197).chr(134) => 'n', chr(197).chr(135) => 'N',
            chr(197).chr(136) => 'n', chr(197).chr(137) => 'N',
            chr(197).chr(138) => 'n', chr(197).chr(139) => 'N',
            chr(197).chr(140) => 'O', chr(197).chr(141) => 'o',
            chr(197).chr(142) => 'O', chr(197).chr(143) => 'o',
            chr(197).chr(144) => 'O', chr(197).chr(145) => 'o',
            chr(197).chr(146) => 'OE',chr(197).chr(147) => 'oe',
            chr(197).chr(148) => 'R',chr(197).chr(149) => 'r',
            chr(197).chr(150) => 'R',chr(197).chr(151) => 'r',
            chr(197).chr(152) => 'R',chr(197).chr(153) => 'r',
            chr(197).chr(154) => 'S',chr(197).chr(155) => 's',
            chr(197).chr(156) => 'S',chr(197).chr(157) => 's',
            chr(197).chr(158) => 'S',chr(197).chr(159) => 's',
            chr(197).chr(160) => 'S', chr(197).chr(161) => 's',
            chr(197).chr(162) => 'T', chr(197).chr(163) => 't',
            chr(197).chr(164) => 'T', chr(197).chr(165) => 't',
            chr(197).chr(166) => 'T', chr(197).chr(167) => 't',
            chr(197).chr(168) => 'U', chr(197).chr(169) => 'u',
            chr(197).chr(170) => 'U', chr(197).chr(171) => 'u',
            chr(197).chr(172) => 'U', chr(197).chr(173) => 'u',
            chr(197).chr(174) => 'U', chr(197).chr(175) => 'u',
            chr(197).chr(176) => 'U', chr(197).chr(177) => 'u',
            chr(197).chr(178) => 'U', chr(197).chr(179) => 'u',
            chr(197).chr(180) => 'W', chr(197).chr(181) => 'w',
            chr(197).chr(182) => 'Y', chr(197).chr(183) => 'y',
            chr(197).chr(184) => 'Y', chr(197).chr(185) => 'Z',
            chr(197).chr(186) => 'z', chr(197).chr(187) => 'Z',
            chr(197).chr(188) => 'z', chr(197).chr(189) => 'Z',
            chr(197).chr(190) => 'z', chr(197).chr(191) => 's'
            );
    }

    // Données membres privées
    //
    protected $uid_;
    protected $displayName_;
    protected $matricule_;
    protected $attributes_;     // Autres attributs / valeurs
    
    protected $firstName_;
    protected $name_;

    protected $chars_;
}

//
// Test
//

$me = new ldapUSer("Jérôme  ", "Henry-BARNAUDIERE", "122345");

echo $me->displayName()." = ".$me->uid();

?>