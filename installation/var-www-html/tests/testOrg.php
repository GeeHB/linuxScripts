<?php

?>
<html>
<head>
    <title>Administration de l'annuaire</title>
    <meta http-equiv="Content-Type" content="text/html; charset=utf-8" />
    <script src="https://use.fontawesome.com/da0ab7e768.js"></script>
    <link rel="stylesheet" type="text/css" href="/tests/ldapOrg.css" />
    <script type="text/javascript">
        /* Affichage ou masquage du bouton des propriétés d'une ou */
        function showProperties(container, show) {
            var prop = container.getElementsByClassName("orgElemProp")[0];
            if (show==true){
                prop.style.visibility="visible";
            }
            else{
                prop.style.visibility="hidden";
            }
        }

        /* Affichage / masquage des sous éléments d'une div */
        function myCheck(arrow){
            var parent = arrow.parentElement;
            var childs;
            /* ma case à cocher*/
            var checkBox = parent.getElementsByTagName("input")[0];
            checkBox.checked = !checkBox.checked;
            childs=parent.parentElement.parentElement.getElementsByClassName("orgChilds")[0];
            if (checkBox.checked){
                childs.style.display="block";
            }
            else{
                childs.style.display="none";
            }
        }

        /* Propriétés d'une ou */
        function editOU(ouID){
            
        }

    </script>
<body>
    <div class="orgContainer">
        <div class="orgParent">
            <div class="orgElem" style="text-indent: 0em;" onmousemove="showProperties(this, true)" onmouseout="showProperties(this, false)">
                <div>
                    <input type="checkbox" unchecked/>
                    <i class="fa fa-caret-right" onclick="myCheck(this)"></i>
                    <i class="fa fa-caret-down" onclick="myCheck(this)"></i>
                </div>
                <div class="orgElemName">Direction Générale des Services</div>
                <div class="orgElemProp" onclick="editOU('1')"><p><i class="fa fa-edit" aria-hidden="true" style="margin: 2px; height: 12px"></i>Propriétés</p></div>
            </div>
            <div class="orgChilds" style="display:none;">
                <div class="orgElem" style="text-indent: 1em;" onmousemove="showProperties(this, true)" onmouseout="showProperties(this, false)">
                    <div class="orgElemName">DGA Ressources</div>
                    <div class="orgElemProp" onclick="editOU('2')"><p><i class="fa fa-edit" aria-hidden="true" style="margin: 2px; height: 12px"></i>Propriétés</p></div>
                </div>
                <div class="orgElem" style="text-indent: 1em;" onmousemove="showProperties(this, true)" onmouseout="showProperties(this, false)">
                    <div class="orgElemName">DGA Service à la Population</div>
                    <div class="orgElemProp" onclick="editOU('3')"><p><i class="fa fa-edit" aria-hidden="true" style="margin: 2px; height: 12px"></i>Propriétés</p></div>
                </div>
            </div>
        </div>
    </div>
</body>
</html>

