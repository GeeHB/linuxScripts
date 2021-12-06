#!/bin/bash

#
#	fortivpn.sh
#
#	Auteur	: JHB
#
#	Version	: 1.0.1 - 3 mai 2020
#
#	Description	: Lancement du VPN
#
#	Attention : le script est lancé par root 
#
#

# Constantes de l'application
#
VPN_SERVER="nomades.cd03.fr"
VPN_USER="henry-barnaudiere.j"

# Le certificat
VPN_CERT="d0d49c59f94ca85f9b3340bae27dce224831b82bac1a9f1b0f56966bdf40fa5c"

# Appel
openfortivpn "$VPN_SERVER" -u "$VPN_USER" --trusted-cert $VPN_CERT